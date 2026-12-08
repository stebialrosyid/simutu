<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Standard;
use App\Models\StandardIndicator;
use App\Models\StandardIndicatorMapping;
use App\Models\StandardVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StandardController extends Controller
{
    public function index(Request $request)
    {
        $query = Standard::query()
            ->with(['institution:id,name', 'workingVersion.indicators', 'activeVersion.indicators'])
            ->withCount(['indicators as indicators_count' => function ($q) {
                $q->whereRaw('standard_indicators.standard_version_id = COALESCE(standards.working_version_id, standards.active_version_id)');
            }])
            ->orderBy('code');

        if ($request->filled('institution_id')) {
            $query->where('institution_id', $request->integer('institution_id'));
        }

        if ($request->filled('source_type')) {
            $request->validate(['source_type' => ['in:sn_dikti,accreditation,institutional']]);
            $query->where('source_type', $request->string('source_type')->toString());
        }

        if ($request->filled('status')) {
            $request->validate(['status' => ['in:draft,active,archived']]);
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(fn ($q) => $q
                ->where('code', 'like', "%{$search}%")
                ->orWhere('title', 'like', "%{$search}%"));
        }

        return $query->paginate(min(max($request->integer('per_page', 20), 1), 100));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'institution_id' => ['required', 'exists:institutions,id'],
            'code' => ['required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:200'],
            'category' => ['nullable', 'string', 'max:100'],
            'source_type' => ['sometimes', Rule::in(['sn_dikti', 'accreditation', 'institutional'])],
            'source_name' => ['nullable', 'string', 'max:200'],
            'reference_code' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'effective_date' => ['nullable', 'date'],
        ]);

        $data['created_by'] = $request->user()->id;
        $standard = DB::transaction(function () use ($data, $request) {
            $standard = Standard::create($data);
            $version = $standard->versions()->create([
                'version_number' => 1,
                'status' => 'draft',
                'effective_date' => $data['effective_date'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            $standard->update(['working_version_id' => $version->id]);
            return $standard;
        });

        return response()->json($standard->load('institution:id,name'), 201);
    }

    public function show(Standard $standard)
    {
        $standard->load(['institution:id,name', 'creator:id,name', 'versions.creator:id,name', 'versions.activator:id,name']);
        $requestedVersionId = request()->query('version_id');
        $version = $requestedVersionId
            ? $standard->versions()->whereKey($requestedVersionId)->firstOrFail()
            : ($standard->workingVersion ?? $standard->activeVersion);
        $standard->setRelation('indicators', $version
            ? $standard->indicators()->where('standard_version_id', $version->id)->with('mappings')->get()
            : collect());
        $standard->setAttribute('display_version', $version);
        return $standard;
    }

    public function update(Request $request, Standard $standard)
    {
        $this->assertWorkingVersion($standard);

        $data = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('standards')->where('institution_id', $standard->institution_id)->ignore($standard->id)],
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'category' => ['sometimes', 'nullable', 'string', 'max:100'],
            'source_type' => ['sometimes', Rule::in(['sn_dikti', 'accreditation', 'institutional'])],
            'source_name' => ['sometimes', 'nullable', 'string', 'max:200'],
            'reference_code' => ['sometimes', 'nullable', 'string', 'max:100'],
            'description' => ['sometimes', 'nullable', 'string'],
            'effective_date' => ['sometimes', 'nullable', 'date'],
        ]);

        $standard->update($data);

        return $this->show($standard->fresh());
    }

    public function destroy(Standard $standard)
    {
        $hasEvaluationResults = DB::table('self_evaluation_results')
            ->whereIn('standard_indicator_id', $standard->indicators()->select('id'))
            ->exists();

        abort_if($hasEvaluationResults, 422, 'Standar tidak dapat dihapus karena indikatornya sudah digunakan dalam Evaluasi Diri. Ubah status menjadi Arsip.');

        $hasAmiChecklist = DB::table('ami_checklist_items')
            ->where(function ($query) use ($standard) {
                $query->whereIn('standard_version_id', $standard->versions()->select('id'))
                    ->orWhereIn('standard_indicator_id', $standard->indicators()->select('id'));
            })
            ->exists();

        abort_if($hasAmiChecklist, 422, 'Standar tidak dapat dihapus karena versi atau indikatornya sudah digunakan dalam instrumen Audit Mutu Internal. Ubah status menjadi Arsip agar riwayat audit tetap terjaga.');

        DB::transaction(function () use ($standard) {
            $standard->indicators()->each(function (StandardIndicator $indicator) {
                $indicator->mappings()->delete();
                $indicator->delete();
            });
            $standard->delete();
        });

        return response()->json(['message' => 'Standar berhasil dihapus.']);
    }

    public function storeIndicator(Request $request, Standard $standard)
    {
        $version = $this->assertWorkingVersion($standard);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('standard_indicators')->where('standard_version_id', $version->id)],
            'statement' => ['required', 'string'],
            'target' => ['nullable', 'string'],
            'measurement_unit' => ['nullable', 'string', 'max:80'],
            'evidence_required' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $indicator = $standard->indicators()->create([...$data, 'standard_version_id' => $version->id]);

        return response()->json($indicator, 201);
    }

    public function updateIndicator(Request $request, Standard $standard, StandardIndicator $indicator)
    {
        abort_unless($indicator->standard_id === $standard->id, 404);
        $version = $this->assertWorkingVersion($standard, $indicator);
        abort_if(DB::table('self_evaluation_results')->where('standard_indicator_id', $indicator->id)->exists(), 422, 'Indikator sudah digunakan dalam Evaluasi Diri dan tidak dapat diubah.');

        $data = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('standard_indicators')->where('standard_version_id', $version->id)->ignore($indicator->id)],
            'statement' => ['sometimes', 'required', 'string'],
            'target' => ['sometimes', 'nullable', 'string'],
            'measurement_unit' => ['sometimes', 'nullable', 'string', 'max:80'],
            'evidence_required' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $indicator->update($data);

        return $indicator->fresh();
    }

    public function destroyIndicator(Standard $standard, StandardIndicator $indicator)
    {
        abort_unless($indicator->standard_id === $standard->id, 404);
        $this->assertWorkingVersion($standard, $indicator);
        abort_if(DB::table('self_evaluation_results')->where('standard_indicator_id', $indicator->id)->exists(), 422, 'Indikator sudah digunakan dalam Evaluasi Diri dan tidak dapat dihapus.');
        $indicator->delete();

        return response()->json(['message' => 'Indikator berhasil dihapus.']);
    }

    public function storeMapping(Request $request, Standard $standard, StandardIndicator $indicator)
    {
        abort_unless($indicator->standard_id === $standard->id, 404);
        $this->assertWorkingVersion($standard, $indicator);

        $data = $request->validate([
            'source_type' => ['required', Rule::in(['sn_dikti', 'accreditation', 'institutional'])],
            'source_name' => ['nullable', 'string', 'max:200'],
            'reference_code' => ['required', 'string', 'max:100'],
            'reference_title' => ['nullable', 'string', 'max:500'],
            'study_program_code' => ['nullable', 'string', 'max:50'],
        ]);

        $mapping = $indicator->mappings()->create($data);
        return response()->json($mapping, 201);
    }

    public function updateMapping(Request $request, Standard $standard, StandardIndicator $indicator, StandardIndicatorMapping $mapping)
    {
        abort_unless($indicator->standard_id === $standard->id && $mapping->standard_indicator_id === $indicator->id, 404);
        $this->assertWorkingVersion($standard, $indicator);

        $data = $request->validate([
            'source_type' => ['sometimes', 'required', Rule::in(['sn_dikti', 'accreditation', 'institutional'])],
            'source_name' => ['sometimes', 'nullable', 'string', 'max:200'],
            'reference_code' => ['sometimes', 'required', 'string', 'max:100'],
            'reference_title' => ['sometimes', 'nullable', 'string', 'max:500'],
            'study_program_code' => ['sometimes', 'nullable', 'string', 'max:50'],
        ]);

        $mapping->update($data);
        return $mapping->fresh();
    }

    public function destroyMapping(Standard $standard, StandardIndicator $indicator, StandardIndicatorMapping $mapping)
    {
        abort_unless($indicator->standard_id === $standard->id && $mapping->standard_indicator_id === $indicator->id, 404);
        $this->assertWorkingVersion($standard, $indicator);

        $mapping->delete();
        return response()->json(['message' => 'Pemetaan referensi berhasil dihapus.']);
    }

    private function assertWorkingVersion(Standard $standard, ?StandardIndicator $indicator = null): StandardVersion
    {
        $version = $standard->workingVersion;
        abort_unless($version && $version->status === 'draft', 422, 'Tidak ada revisi Draft yang sedang dikerjakan. Buat revisi baru terlebih dahulu.');
        if ($indicator) {
            abort_unless($indicator->standard_id === $standard->id && $indicator->standard_version_id === $version->id, 422, 'Indikator bukan bagian dari versi Draft yang sedang dikerjakan.');
        }
        return $version;
    }

    public function createRevision(Request $request, Standard $standard)
    {
        $data = $request->validate(['revision_reason' => ['required', 'string', 'min:5', 'max:3000']]);
        abort_unless($standard->status === 'active', 422, 'Revisi baru hanya dapat dibuat dari standar yang berstatus Aktif.');
        abort_if($standard->working_version_id, 422, 'Masih ada revisi Draft yang belum diselesaikan.');
        $source = $standard->activeVersion;
        abort_unless($source, 422, 'Standar belum memiliki versi aktif yang dapat direvisi.');

        $version = DB::transaction(function () use ($request, $standard, $source, $data) {
            $nextNumber = ((int) $standard->versions()->max('version_number')) + 1;
            $draft = $standard->versions()->create([
                'version_number' => $nextNumber,
                'status' => 'draft',
                'revision_reason' => $data['revision_reason'],
                'created_by' => $request->user()->id,
            ]);
            $source->load('standard');
            $indicators = StandardIndicator::where('standard_version_id', $source->id)->with('mappings')->get();
            foreach ($indicators as $indicator) {
                $copy = StandardIndicator::create([
                    'standard_id' => $standard->id,
                    'standard_version_id' => $draft->id,
                    'code' => $indicator->code,
                    'statement' => $indicator->statement,
                    'target' => $indicator->target,
                    'measurement_unit' => $indicator->measurement_unit,
                    'evidence_required' => $indicator->evidence_required,
                    'sort_order' => $indicator->sort_order,
                ]);
                foreach ($indicator->mappings as $mapping) {
                    $copy->mappings()->create($mapping->only([
                        'source_type', 'source_name', 'reference_code', 'reference_title', 'study_program_code',
                    ]));
                }
            }
            $standard->update(['working_version_id' => $draft->id, 'version' => $nextNumber]);
            return $draft;
        });

        return response()->json(['message' => 'Draft revisi berhasil dibuat.', 'version' => $version->load('creator:id,name')], 201);
    }

    public function activateVersion(Request $request, Standard $standard, StandardVersion $version)
    {
        abort_unless($version->standard_id === $standard->id, 404);
        abort_unless($version->status === 'draft' && $standard->working_version_id === $version->id, 422, 'Hanya versi Draft yang sedang dikerjakan dapat diaktifkan.');
        $data = $request->validate(['effective_date' => ['required', 'date']]);
        abort_if(!StandardIndicator::where('standard_version_id', $version->id)->exists(), 422, 'Tambahkan minimal satu indikator sebelum mengaktifkan standar.');

        DB::transaction(function () use ($request, $standard, $version, $data) {
            if ($standard->active_version_id) {
                StandardVersion::whereKey($standard->active_version_id)->update(['status' => 'archived']);
            }
            $version->update([
                'status' => 'active',
                'effective_date' => $data['effective_date'],
                'activated_by' => $request->user()->id,
                'activated_at' => now(),
            ]);
            $standard->update([
                'active_version_id' => $version->id,
                'working_version_id' => null,
                'version' => $version->version_number,
                'status' => 'active',
                'effective_date' => $data['effective_date'],
            ]);
        });

        return response()->json(['message' => 'Versi standar berhasil diaktifkan.', 'version' => $version->fresh()]);
    }

    private function worksheetRowsWithFormattedTargets($worksheet): array
    {
        $rows = $worksheet->toArray(null, false, false, false);
        if (!$rows) {
            return $rows;
        }

        $headers = array_map(fn ($value) => trim((string) $value), $rows[0]);
        $targetIndex = array_search('target', $headers, true);
        if ($targetIndex === false) {
            return $rows;
        }

        // Keep Excel's displayed value for numeric targets, e.g. 0.8 with
        // percentage formatting becomes the text "80%" before validation.
        for ($rowIndex = 1; $rowIndex < count($rows); $rowIndex++) {
            $cell = $worksheet->getCell([$targetIndex + 1, $rowIndex + 1]);
            if ($cell->getDataType() === 'n') {
                $rows[$rowIndex][$targetIndex] = $cell->getFormattedValue();
            }
        }

        return $rows;
    }

    public function indicatorImportTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Indikator');
        $headers = [
            'indicator_code', 'indicator_statement', 'target', 'measurement_unit',
            'evidence_required', 'mapped_source_type', 'mapped_source_name',
            'mapped_reference_code', 'mapped_reference_title', 'study_program_code',
        ];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray([
            ['IND-001', 'Contoh rumusan indikator terukur', '100%', 'Persen', 'yes', 'accreditation', 'BAN-PT', 'LED-01', 'Kriteria terkait', ''],
            ['IND-002', 'Contoh rumusan indikator kedua', '80%', 'Persen', 'yes', 'accreditation', 'LAMEMBA', 'KR-02', 'Kriteria LAM terkait', 'ES'],
        ], null, 'A2');
        $sheet->freezePane('A2');
        $sheet->getStyle('A1:J1')->getFont()->setBold(true);
        $sheet->getStyle('C2:C2001')->getNumberFormat()->setFormatCode('@');
        foreach (range('A', 'J') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'template-indikator-simutu.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importIndicators(Request $request, Standard $standard)
    {
        $version = $this->assertWorkingVersion($standard);
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
        ]);

        $uploaded = $request->file('file');
        $isXlsx = str_contains(strtolower((string) $uploaded->getMimeType()), 'spreadsheetml.sheet');
        try {
            if ($isXlsx) {
                $spreadsheet = IOFactory::load($uploaded->getRealPath());
                $worksheet = $spreadsheet->getActiveSheet();
                if ($worksheet->getHighestDataRow() > 2001) {
                    $spreadsheet->disconnectWorksheets();
                    return response()->json(['message' => 'Maksimal 2.000 baris data ditambah satu baris header per proses impor.'], 422);
                }
                $rawRows = $this->worksheetRowsWithFormattedTargets($worksheet);
                $spreadsheet->disconnectWorksheets();
            } else {
                $handle = fopen($uploaded->getRealPath(), 'r');
                if (!$handle) {
                    return response()->json(['message' => 'File tidak dapat dibaca.'], 422);
                }
                $firstLine = fgets($handle);
                rewind($handle);
                $delimiter = substr_count((string) $firstLine, ';') > substr_count((string) $firstLine, ',') ? ';' : ',';
                $rawRows = [];
                while (($values = fgetcsv($handle, 0, $delimiter)) !== false) {
                    if (count($rawRows) >= 2001) {
                        fclose($handle);
                        return response()->json(['message' => 'Maksimal 2.000 baris data ditambah satu baris header per proses impor.'], 422);
                    }
                    $rawRows[] = $values;
                }
                fclose($handle);
            }
        } catch (\Throwable $exception) {
            return response()->json(['message' => 'File tidak dapat dibaca. Gunakan template Excel indikator SIMUTU.'], 422);
        }

        if (count($rawRows) < 2) {
            return response()->json(['message' => 'File belum berisi baris indikator.'], 422);
        }

        $headers = array_map(fn ($value) => trim((string) $value), array_shift($rawRows));
        $required = ['indicator_code', 'indicator_statement'];
        if (array_diff($required, $headers)) {
            return response()->json(['message' => 'Kolom wajib tidak ditemukan. Gunakan template indikator SIMUTU.', 'required_columns' => $required], 422);
        }

        $rows = [];
        $errors = [];
        foreach ($rawRows as $index => $values) {
            if (count(array_filter($values, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }
            if (count($rows) >= 2000) {
                return response()->json(['message' => 'Maksimal 2.000 baris per proses impor.'], 422);
            }
            $values = array_pad(array_slice($values, 0, count($headers)), count($headers), null);
            $data = array_combine($headers, $values);
            $line = $index + 2;
            $validator = Validator::make($data, [
                'indicator_code' => ['required', 'string', 'max:50'],
                'indicator_statement' => ['required', 'string'],
                'target' => ['nullable', 'string', 'max:100'],
                'measurement_unit' => ['nullable', 'string', 'max:80'],
                'evidence_required' => ['nullable', 'in:yes,no,1,0,true,false,ya,tidak'],
                'mapped_source_type' => ['nullable', Rule::in(['sn_dikti', 'accreditation', 'institutional'])],
                'mapped_source_name' => ['nullable', 'string', 'max:200'],
                'mapped_reference_code' => ['nullable', 'string', 'max:100'],
                'mapped_reference_title' => ['nullable', 'string', 'max:500'],
                'study_program_code' => ['nullable', 'string', 'max:50'],
            ]);
            if ($validator->fails()) {
                $errors[] = ['baris' => $line, 'kesalahan' => $validator->errors()->all()];
                continue;
            }
            if (!empty($data['mapped_reference_code']) && empty($data['mapped_source_type'])) {
                $errors[] = ['baris' => $line, 'kesalahan' => ['mapped_source_type wajib diisi jika pemetaan digunakan.']];
                continue;
            }
            $rows[] = ['data' => $data, 'line' => $line];
        }

        if ($errors) {
            return response()->json([
                'message' => 'Impor dibatalkan karena ada data yang perlu diperbaiki.',
                'errors' => array_slice($errors, 0, 50),
                'error_count' => count($errors),
            ], 422);
        }
        if (!$rows) {
            return response()->json(['message' => 'Tidak ada baris indikator yang dapat diimpor.'], 422);
        }

        $summary = DB::transaction(function () use ($rows, $standard, $version) {
            $created = 0;
            $skipped = 0;
            $mappingsCreated = 0;
            foreach ($rows as $row) {
                $data = $row['data'];
                $indicator = StandardIndicator::firstOrCreate(
                    ['standard_id' => $standard->id, 'standard_version_id' => $version->id, 'code' => trim($data['indicator_code'])],
                    [
                        'statement' => trim($data['indicator_statement']),
                        'target' => $data['target'] ?: null,
                        'measurement_unit' => $data['measurement_unit'] ?: null,
                        'evidence_required' => in_array(strtolower(trim((string) ($data['evidence_required'] ?? 'yes'))), ['yes', '1', 'true', 'ya'], true),
                        'sort_order' => 0,
                    ]
                );
                $indicator->wasRecentlyCreated ? $created++ : $skipped++;

                if (!empty($data['mapped_reference_code'])) {
                    $mapping = DB::table('standard_indicator_mappings')->where([
                        'standard_indicator_id' => $indicator->id,
                        'source_type' => $data['mapped_source_type'],
                        'reference_code' => trim($data['mapped_reference_code']),
                        'study_program_code' => $data['study_program_code'] ?: null,
                    ])->first();
                    if (!$mapping) {
                        DB::table('standard_indicator_mappings')->insert([
                            'standard_indicator_id' => $indicator->id,
                            'source_type' => $data['mapped_source_type'],
                            'source_name' => $data['mapped_source_name'] ?: null,
                            'reference_code' => trim($data['mapped_reference_code']),
                            'reference_title' => $data['mapped_reference_title'] ?: null,
                            'study_program_code' => $data['study_program_code'] ?: null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $mappingsCreated++;
                    }
                }
            }
            return compact('created', 'skipped', 'mappingsCreated');
        });

        return response()->json([
            'message' => 'Impor indikator selesai diproses.',
            'summary' => $summary,
            'rows_processed' => count($rows),
        ]);
    }

    public function importTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Standar');
        $headers = [
            'standard_code', 'standard_title', 'source_type', 'source_name', 'reference_code',
            'category', 'description', 'indicator_code', 'indicator_statement', 'target',
            'measurement_unit', 'mapped_source_type', 'mapped_source_name',
            'mapped_reference_code', 'mapped_reference_title', 'study_program_code',
        ];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray([
            ['STD-001', 'Standar Kompetensi Lulusan', 'sn_dikti', 'Permendikbudristek SN Dikti', 'STD-SN-01', 'Pendidikan', 'Deskripsi standar', 'IND-001', 'Rumusan indikator pertama', '100%', 'Persen', 'accreditation', 'BAN-PT', 'LED-01', 'Kriteria terkait', null],
            ['STD-001', 'Standar Kompetensi Lulusan', 'sn_dikti', 'Permendikbudristek SN Dikti', 'STD-SN-01', 'Pendidikan', 'Deskripsi standar', 'IND-002', 'Rumusan indikator kedua', '80%', 'Persen', 'accreditation', 'LAMEMBA', 'KR-02', 'Kriteria LAM terkait', 'S1-MNJ'],
            ['STD-002', 'Standar Isi Pembelajaran', 'institutional', 'Standar Internal STEBIA', 'STD-INT-02', 'Pendidikan', 'Standar tambahan', null, null, null, null, null, null, null, null, null],
        ], null, 'A2');
        $sheet->freezePane('A2');
        $sheet->getStyle('A1:P1')->getFont()->setBold(true);
        $sheet->getStyle('J2:J2001')->getNumberFormat()->setFormatCode('@');
        foreach (range('A', 'P') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'template-impor-standar-simutu.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'institution_id' => ['required', 'exists:institutions,id'],
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
        ]);

        $uploaded = $request->file('file');
        $isXlsx = str_contains(strtolower((string) $uploaded->getMimeType()), 'spreadsheetml.sheet');
        $rawRows = [];

        if ($isXlsx) {
            try {
                $spreadsheet = IOFactory::load($uploaded->getRealPath());
                $worksheet = $spreadsheet->getActiveSheet();
                if ($worksheet->getHighestDataRow() > 2001) {
                    $spreadsheet->disconnectWorksheets();
                    return response()->json(['message' => 'Maksimal 2.000 baris data ditambah satu baris header per proses impor.'], 422);
                }
                $rawRows = $this->worksheetRowsWithFormattedTargets($worksheet);
                $spreadsheet->disconnectWorksheets();
            } catch (\Throwable $exception) {
                return response()->json(['message' => 'File Excel tidak dapat dibaca. Pastikan menggunakan template .xlsx dari SIMUTU.'], 422);
            }
        } else {
            $handle = fopen($uploaded->getRealPath(), 'r');
            if (!$handle) {
                return response()->json(['message' => 'File tidak dapat dibaca.'], 422);
            }
            $firstLine = fgets($handle);
            rewind($handle);
            $delimiter = substr_count((string) $firstLine, ';') > substr_count((string) $firstLine, ',') ? ';' : ',';
            while (($values = fgetcsv($handle, 0, $delimiter)) !== false) {
                if (count($rawRows) >= 2001) {
                    fclose($handle);
                    return response()->json(['message' => 'Maksimal 2.000 baris data ditambah satu baris header per proses impor.'], 422);
                }
                $rawRows[] = $values;
            }
            fclose($handle);
        }

        if (count($rawRows) < 1) {
            return response()->json(['message' => 'File kosong atau formatnya tidak sesuai.'], 422);
        }

        $headers = array_map(fn ($value) => trim((string) $value), array_shift($rawRows));
        $headers[0] = preg_replace('/^\\xEF\\xBB\\xBF/', '', $headers[0] ?? '');
        $required = ['standard_code', 'standard_title', 'source_type'];
        if (array_diff($required, $headers)) {
            return response()->json([
                'message' => 'Kolom wajib tidak ditemukan. Unduh dan gunakan template Excel SIMUTU.',
                'required_columns' => $required,
            ], 422);
        }

        $rows = [];
        $line = 1;
        foreach ($rawRows as $values) {
            $line++;
            if (count(array_filter($values, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }
            if (count($rows) >= 2000) {
                return response()->json(['message' => 'Maksimal 2.000 baris per proses impor.'], 422);
            }
            $normalized = array_pad(array_slice($values, 0, count($headers)), count($headers), null);
            $rows[] = ['line' => $line, 'data' => array_combine($headers, $normalized)];
        }

        $allowedSources = ['sn_dikti', 'accreditation', 'institutional'];
        $errors = [];
        foreach ($rows as $row) {
            $data = $row['data'];
            $validator = Validator::make($data, [
                'standard_code' => ['required', 'string', 'max:50'],
                'standard_title' => ['required', 'string', 'max:200'],
                'source_type' => ['required', Rule::in($allowedSources)],
                'source_name' => ['nullable', 'string', 'max:200'],
                'reference_code' => ['nullable', 'string', 'max:100'],
                'category' => ['nullable', 'string', 'max:100'],
                'description' => ['nullable', 'string'],
                'indicator_code' => ['nullable', 'string', 'max:50'],
                'indicator_statement' => ['nullable', 'string'],
                'target' => ['nullable', 'string'],
                'measurement_unit' => ['nullable', 'string', 'max:80'],
                'mapped_source_type' => ['nullable', Rule::in($allowedSources)],
                'mapped_source_name' => ['nullable', 'string', 'max:200'],
                'mapped_reference_code' => ['nullable', 'string', 'max:100'],
                'mapped_reference_title' => ['nullable', 'string', 'max:500'],
                'study_program_code' => ['nullable', 'string', 'max:50'],
            ]);
            if ($validator->fails()) {
                $errors[] = ['baris' => $row['line'], 'kesalahan' => $validator->errors()->all()];
            }
            if (!empty($data['indicator_code']) && empty($data['indicator_statement'])) {
                $errors[] = ['baris' => $row['line'], 'kesalahan' => ['Rumusan indikator wajib diisi jika kode indikator diisi.']];
            }
            if (!empty($data['mapped_reference_code']) && empty($data['mapped_source_type'])) {
                $errors[] = ['baris' => $row['line'], 'kesalahan' => ['Jenis sumber pemetaan wajib dipilih jika kode referensi pemetaan diisi.']];
            }
        }

        if ($errors) {
            return response()->json([
                'message' => 'Impor dibatalkan karena ada data yang perlu diperbaiki.',
                'errors' => array_slice($errors, 0, 50),
                'error_count' => count($errors),
            ], 422);
        }

        $summary = DB::transaction(function () use ($rows, $request) {
            $standardsCreated = 0;
            $indicatorsCreated = 0;
            $mappingsCreated = 0;

            foreach ($rows as $row) {
                $data = $row['data'];
                $standard = Standard::firstOrCreate(
                    ['institution_id' => $request->integer('institution_id'), 'code' => trim($data['standard_code'])],
                    [
                        'title' => trim($data['standard_title']),
                        'source_type' => $data['source_type'],
                        'source_name' => $data['source_name'] ?: null,
                        'reference_code' => $data['reference_code'] ?: null,
                        'category' => $data['category'] ?: null,
                        'description' => $data['description'] ?: null,
                        'created_by' => $request->user()->id,
                    ]
                );
                if ($standard->wasRecentlyCreated) {
                    $version = $standard->versions()->create([
                        'version_number' => 1,
                        'status' => 'draft',
                        'created_by' => $request->user()->id,
                    ]);
                    $standard->update(['working_version_id' => $version->id]);
                    $standardsCreated++;
                }

                $version = $standard->workingVersion;
                abort_unless($version && $version->status === 'draft', 422, 'Impor hanya dapat dilakukan pada standar yang memiliki Draft aktif.');

                if (!empty($data['indicator_code'])) {
                    $indicator = StandardIndicator::firstOrCreate(
                        ['standard_id' => $standard->id, 'standard_version_id' => $version->id, 'code' => trim($data['indicator_code'])],
                        [
                            'statement' => trim($data['indicator_statement']),
                            'target' => $data['target'] ?: null,
                            'measurement_unit' => $data['measurement_unit'] ?: null,
                            'sort_order' => 0,
                        ]
                    );
                    if ($indicator->wasRecentlyCreated) {
                        $indicatorsCreated++;
                    }

                    if (!empty($data['mapped_reference_code'])) {
                        $mapping = DB::table('standard_indicator_mappings')->where([
                            'standard_indicator_id' => $indicator->id,
                            'source_type' => $data['mapped_source_type'],
                            'reference_code' => trim($data['mapped_reference_code']),
                            'study_program_code' => $data['study_program_code'] ?: null,
                        ])->first();

                        if (!$mapping) {
                            DB::table('standard_indicator_mappings')->insert([
                                'standard_indicator_id' => $indicator->id,
                                'source_type' => $data['mapped_source_type'],
                                'source_name' => $data['mapped_source_name'] ?: null,
                                'reference_code' => trim($data['mapped_reference_code']),
                                'reference_title' => $data['mapped_reference_title'] ?: null,
                                'study_program_code' => $data['study_program_code'] ?: null,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                            $mappingsCreated++;
                        }
                    }
                }
            }

            return compact('standardsCreated', 'indicatorsCreated', 'mappingsCreated');
        });

        return response()->json([
            'message' => 'Impor data standar berhasil diproses.',
            'summary' => $summary,
            'rows_processed' => count($rows),
        ]);
    }
}
