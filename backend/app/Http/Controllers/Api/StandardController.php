<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Standard;
use App\Models\StandardIndicator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class StandardController extends Controller
{
    public function index(Request $request)
    {
        $query = Standard::query()
            ->with(['institution:id,name', 'indicators.mappings'])
            ->withCount('indicators')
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
        $standard = Standard::create($data);

        return response()->json($standard->load('institution:id,name'), 201);
    }

    public function show(Standard $standard)
    {
        return $standard->load(['institution:id,name', 'indicators.mappings', 'creator:id,name']);
    }

    public function update(Request $request, Standard $standard)
    {
        $data = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('standards')->where('institution_id', $standard->institution_id)->ignore($standard->id)],
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'category' => ['sometimes', 'nullable', 'string', 'max:100'],
            'source_type' => ['sometimes', Rule::in(['sn_dikti', 'accreditation', 'institutional'])],
            'source_name' => ['sometimes', 'nullable', 'string', 'max:200'],
            'reference_code' => ['sometimes', 'nullable', 'string', 'max:100'],
            'description' => ['sometimes', 'nullable', 'string'],
            'effective_date' => ['sometimes', 'nullable', 'date'],
            'status' => ['sometimes', Rule::in(['draft', 'active', 'archived'])],
        ]);

        $standard->update($data);

        return $standard->fresh()->load(['institution:id,name', 'indicators.mappings']);
    }

    public function storeIndicator(Request $request, Standard $standard)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('standard_indicators')->where('standard_id', $standard->id)],
            'statement' => ['required', 'string'],
            'target' => ['nullable', 'string'],
            'measurement_unit' => ['nullable', 'string', 'max:80'],
            'evidence_required' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $indicator = $standard->indicators()->create($data);

        return response()->json($indicator, 201);
    }

    public function updateIndicator(Request $request, Standard $standard, StandardIndicator $indicator)
    {
        abort_unless($indicator->standard_id === $standard->id, 404);

        $data = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('standard_indicators')->where('standard_id', $standard->id)->ignore($indicator->id)],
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
        $indicator->delete();

        return response()->json(['message' => 'Indikator berhasil dihapus.']);
    }

    public function importTemplate()
    {
        $csv = implode(PHP_EOL, [
            'standard_code,standard_title,source_type,source_name,reference_code,category,description,indicator_code,indicator_statement,target,measurement_unit,mapped_source_type,mapped_source_name,mapped_reference_code,mapped_reference_title,study_program_code',
            'STD-001,Standar Kompetensi Lulusan,sn_dikti,Permendikbudristek SN Dikti,STD-SN-01,Pendidikan,Deskripsi standar,IND-001,"Rumusan indikator pertama",100%,Persen,accreditation,BAN-PT,LED-01,"Kriteria terkait",',
            'STD-001,Standar Kompetensi Lulusan,sn_dikti,Permendikbudristek SN Dikti,STD-SN-01,Pendidikan,Deskripsi standar,IND-002,"Rumusan indikator kedua",80%,Persen,accreditation,LAMEMBA,KR-02,"Kriteria LAM terkait",S1-MNJ',
            'STD-002,Standar Isi Pembelajaran,institutional,Standar Internal STEBIA,STD-INT-02,Pendidikan,Standar tambahan,,,,,,,,,',
        ]) . PHP_EOL;

        return response()->streamDownload(function () use ($csv) {
            echo chr(239) . chr(187) . chr(191) . $csv;
        }, 'template-impor-standar-simutu.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'institution_id' => ['required', 'exists:institutions,id'],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if (!$handle) {
            return response()->json(['message' => 'File tidak dapat dibaca.'], 422);
        }

        $firstLine = fgets($handle);
        rewind($handle);
        $delimiter = substr_count((string) $firstLine, ';') > substr_count((string) $firstLine, ',') ? ';' : ',';
        $headers = fgetcsv($handle, 0, $delimiter);
        if (!$headers) {
            fclose($handle);
            return response()->json(['message' => 'File CSV kosong atau formatnya tidak sesuai.'], 422);
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', trim($headers[0]));
        $required = ['standard_code', 'standard_title', 'source_type'];
        if (array_diff($required, $headers)) {
            fclose($handle);
            return response()->json([
                'message' => 'Kolom wajib tidak ditemukan. Unduh dan gunakan template SIMUTU.',
                'required_columns' => $required,
            ], 422);
        }

        $rows = [];
        $line = 1;
        while (($values = fgetcsv($handle, 0, $delimiter)) !== false) {
            $line++;
            if (count(array_filter($values, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }
            if (count($rows) >= 2000) {
                fclose($handle);
                return response()->json(['message' => 'Maksimal 2.000 baris per proses impor.'], 422);
            }
            $rows[] = ['line' => $line, 'data' => array_combine(
                $headers,
                array_pad(array_slice($values, 0, count($headers)), count($headers), null)
            )];
        }
        fclose($handle);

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
                    $standardsCreated++;
                }

                if (!empty($data['indicator_code'])) {
                    $indicator = StandardIndicator::firstOrCreate(
                        ['standard_id' => $standard->id, 'code' => trim($data['indicator_code'])],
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
