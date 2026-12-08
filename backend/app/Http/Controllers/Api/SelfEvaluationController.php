<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SelfEvaluation;
use App\Models\SelfEvaluationEvidence;
use App\Models\SelfEvaluationResult;
use App\Models\StandardIndicator;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\Unit;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SelfEvaluationController extends Controller
{
    private function isGlobalManager(User $user): bool
    {
        return $user->hasRole('Super Admin') || $user->hasRole('Admin SPMI');
    }

    private function isGlobalReader(User $user): bool
    {
        return $this->isGlobalManager($user) || $user->hasRole('Reviewer');
    }

    private function userHasScope(User $user, string $type, ?int $id, int $institutionId): bool
    {
        if ($this->isGlobalManager($user)) return true;
        if (!$id && $type !== 'institution') return false;

        $scopes = DB::table('user_ami_scopes')->where('user_id', $user->id)->get();
        foreach ($scopes as $scope) {
            if ($scope->auditee_type === 'institution' && (int) $scope->auditee_id === $institutionId) return true;
            if ($type === 'institution') continue;
            if ($scope->auditee_type === $type && (int) $scope->auditee_id === (int) $id) return true;
            if ($scope->auditee_type === 'faculty' && $type === 'study_program') {
                if (StudyProgram::whereKey($id)->where('faculty_id', $scope->auditee_id)->exists()) return true;
            }
        }
        return false;
    }

    private function assertEvaluationAccess(Request $request, SelfEvaluation $evaluation, bool $manage = false): void
    {
        $user = $request->user();
        if ($manage) {
            abort_unless($user->hasPermission('self-evaluation.manage'), 403, 'Anda tidak memiliki hak untuk mengubah evaluasi diri.');
        }
        if ($this->isGlobalReader($user)) return;
        abort_unless($user->hasRole('Auditee'), 403, 'Anda tidak memiliki akses ke evaluasi diri.');
        abort_unless($this->userHasScope($user, $evaluation->scope_type, $evaluation->scope_id ? (int) $evaluation->scope_id : null, (int) $evaluation->institution_id), 403, 'Evaluasi diri ini berada di luar ruang lingkup akun Anda.');
    }

    private function validateEvaluationScope(array $data): array
    {
        $type = $data['scope_type'] ?? 'institution';
        $id = $data['scope_id'] ?? null;
        $institutionId = (int) $data['institution_id'];

        if ($type === 'institution') {
            $data['scope_type'] = 'institution';
            $data['scope_id'] = null;
            return $data;
        }

        abort_if(!$id, 422, 'Pilih data ruang lingkup evaluasi terlebih dahulu.');
        $valid = match ($type) {
            'faculty' => Faculty::where('institution_id', $institutionId)->whereKey($id)->exists(),
            'study_program' => StudyProgram::whereHas('faculty', fn ($q) => $q->where('institution_id', $institutionId))->whereKey($id)->exists(),
            'unit' => Unit::where('institution_id', $institutionId)->whereKey($id)->exists(),
            default => false,
        };
        abort_unless($valid, 422, 'Ruang lingkup evaluasi tidak ditemukan atau bukan bagian dari institusi yang dipilih.');

        $data['scope_type'] = $type;
        $data['scope_id'] = (int) $id;
        return $data;
    }

    private function scopeQueryToUser($query, User $user): void
    {
        if ($this->isGlobalReader($user)) return;
        $scopes = DB::table('user_ami_scopes')->where('user_id', $user->id)->get();
        if ($scopes->isEmpty()) {
            $query->whereRaw('1 = 0');
            return;
        }
        $query->where(function ($outer) use ($scopes) {
            foreach ($scopes as $scope) {
                if ($scope->auditee_type === 'institution') {
                    $outer->orWhere('institution_id', $scope->auditee_id);
                } elseif ($scope->auditee_type === 'faculty') {
                    $programIds = StudyProgram::where('faculty_id', $scope->auditee_id)->pluck('id')->all();
                    $outer->orWhere(function ($q) use ($scope, $programIds) {
                        $q->where('scope_type', 'faculty')->where('scope_id', $scope->auditee_id);
                        if ($programIds) $q->orWhere(fn ($p) => $p->where('scope_type', 'study_program')->whereIn('scope_id', $programIds));
                    });
                } else {
                    $outer->orWhere(fn ($q) => $q->where('scope_type', $scope->auditee_type)->where('scope_id', $scope->auditee_id));
                }
            }
        });
    }
    public function options(Request $request)
    {
        $user = $request->user();
        if ($this->isGlobalReader($user)) {
            return response()->json([
                'institutions' => Institution::orderBy('name')->get(['id', 'name']),
                'faculties' => Faculty::orderBy('name')->get(['id', 'institution_id', 'name']),
                'study_programs' => StudyProgram::with('faculty:id,name')->orderBy('name')->get(['id', 'faculty_id', 'name']),
                'units' => Unit::orderBy('name')->get(['id', 'institution_id', 'name']),
                'allowed_scope_types' => ['institution', 'faculty', 'study_program', 'unit'],
            ]);
        }

        $scopes = DB::table('user_ami_scopes')->where('user_id', $user->id)->get();
        $institutionIds = $scopes->where('auditee_type', 'institution')->pluck('auditee_id')->all();
        $facultyIds = $scopes->where('auditee_type', 'faculty')->pluck('auditee_id')->all();
        $programIds = $scopes->where('auditee_type', 'study_program')->pluck('auditee_id')->all();
        $unitIds = $scopes->where('auditee_type', 'unit')->pluck('auditee_id')->all();

        if ($institutionIds) {
            $faculties = Faculty::whereIn('institution_id', $institutionIds)->orderBy('name')->get(['id', 'institution_id', 'name']);
            $programs = StudyProgram::whereHas('faculty', fn ($q) => $q->whereIn('institution_id', $institutionIds))->with('faculty:id,name')->orderBy('name')->get(['id', 'faculty_id', 'name']);
            $units = Unit::whereIn('institution_id', $institutionIds)->orderBy('name')->get(['id', 'institution_id', 'name']);
            $institutions = Institution::whereIn('id', $institutionIds)->orderBy('name')->get(['id', 'name']);
        } else {
            $childProgramIds = $facultyIds ? StudyProgram::whereIn('faculty_id', $facultyIds)->pluck('id')->all() : [];
            $programIds = array_values(array_unique([...$programIds, ...$childProgramIds]));
            $programFacultyIds = $programIds ? StudyProgram::whereIn('id', $programIds)->pluck('faculty_id')->all() : [];
            $facultyIds = array_values(array_unique([...$facultyIds, ...$programFacultyIds]));
            $faculties = Faculty::whereIn('id', $facultyIds)->orderBy('name')->get(['id', 'institution_id', 'name']);
            $programs = StudyProgram::whereIn('id', $programIds)->with('faculty:id,name')->orderBy('name')->get(['id', 'faculty_id', 'name']);
            $units = Unit::whereIn('id', $unitIds)->orderBy('name')->get(['id', 'institution_id', 'name']);
            $institutionIds = $faculties->pluck('institution_id')->merge($units->pluck('institution_id'))->unique()->values()->all();
            $institutions = Institution::whereIn('id', $institutionIds)->orderBy('name')->get(['id', 'name']);
        }

        $allowedScopeTypes = [];
        if ($scopes->contains('auditee_type', 'institution')) {
            $allowedScopeTypes = ['institution', 'faculty', 'study_program', 'unit'];
        } else {
            foreach ($scopes as $scope) {
                if ($scope->auditee_type === 'faculty') {
                    $allowedScopeTypes = array_merge($allowedScopeTypes, ['faculty', 'study_program']);
                } else {
                    $allowedScopeTypes[] = $scope->auditee_type;
                }
            }
            $allowedScopeTypes = array_values(array_unique($allowedScopeTypes));
        }

        return response()->json([
            'institutions' => $institutions,
            'faculties' => $faculties,
            'study_programs' => $programs,
            'units' => $units,
            'allowed_scope_types' => $allowedScopeTypes,
        ]);
    }

    public function index(Request $request)
    {
        $query = SelfEvaluation::query()
            ->with(['institution:id,name', 'academicYear:id,name', 'creator:id,name', 'faculty:id,name', 'studyProgram:id,name', 'scopeUnit:id,name'])
            ->withCount('results')
            ->latest();

        $this->scopeQueryToUser($query, $request->user());

        if ($request->filled('status')) {
            $request->validate(['status' => [Rule::in(['draft', 'in_progress', 'submitted', 'returned', 'verified', 'closed'])]]);
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('institution_id')) {
            $query->where('institution_id', $request->integer('institution_id'));
        }

        return $query->paginate(min(max($request->integer('per_page', 20), 1), 100));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'institution_id' => ['required', 'exists:institutions,id'],
            'academic_year_id' => ['nullable', 'exists:academic_years,id'],
            'scope_type' => ['nullable', Rule::in(['institution', 'faculty', 'study_program', 'unit'])],
            'scope_id' => ['nullable', 'integer', 'min:1'],
            'title' => ['required', 'string', 'max:200'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);

        $data = $this->validateEvaluationScope($data);
        abort_unless($this->userHasScope($request->user(), $data['scope_type'], $data['scope_id'], (int) $data['institution_id']), 403, 'Ruang lingkup evaluasi berada di luar kewenangan akun Anda.');
        $data['created_by'] = $request->user()->id;
        $data['status'] = 'draft';
        $evaluation = SelfEvaluation::create($data);

        return response()->json($evaluation->load(['institution:id,name', 'creator:id,name']), 201);
    }

    public function show(Request $request, SelfEvaluation $selfEvaluation)
    {
        $this->assertEvaluationAccess($request, $selfEvaluation);
        return $selfEvaluation->load([
            'institution:id,name',
            'academicYear:id,name',
            'creator:id,name',
            'faculty:id,name',
            'studyProgram:id,name',
            'scopeUnit:id,name',
            'reviewer:id,name',
            'results.indicator.standard:id,code,title',
            'results.unit:id,code,name',
            'results.evidences:id,self_evaluation_result_id,original_name,mime_type,file_size,description,created_at',
        ]);
    }

    public function update(Request $request, SelfEvaluation $selfEvaluation)
    {
        $this->assertEvaluationAccess($request, $selfEvaluation, true);
        abort_unless(in_array($selfEvaluation->status, ['draft', 'in_progress', 'returned'], true), 422, 'Evaluasi hanya dapat diubah ketika masih berupa draft, berjalan, atau dikembalikan.');

        $data = $request->validate([
            'institution_id' => ['sometimes', 'required', 'exists:institutions,id'],
            'scope_type' => ['sometimes', 'required', Rule::in(['institution', 'faculty', 'study_program', 'unit'])],
            'scope_id' => ['nullable', 'integer', 'min:1'],
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'period_start' => ['sometimes', 'required', 'date'],
            'period_end' => ['sometimes', 'required', 'date'],
            'status' => ['sometimes', Rule::in(['draft', 'in_progress'])],
        ]);

        $start = $data['period_start'] ?? $selfEvaluation->period_start->toDateString();
        $end = $data['period_end'] ?? $selfEvaluation->period_end->toDateString();
        validator(['start' => $start, 'end' => $end], ['end' => ['after_or_equal:start']])->validate();

        $data = $this->validateEvaluationScope([...$selfEvaluation->only(['institution_id', 'scope_type', 'scope_id']), ...$data]);
        abort_unless($this->userHasScope($request->user(), $data['scope_type'], $data['scope_id'], (int) $data['institution_id']), 403, 'Ruang lingkup evaluasi berada di luar kewenangan akun Anda.');
        $selfEvaluation->update($data);

        return $selfEvaluation->fresh()->load('institution:id,name');
    }

    public function destroy(Request $request, SelfEvaluation $selfEvaluation)
    {
        $this->assertEvaluationAccess($request, $selfEvaluation, true);
        abort_unless($selfEvaluation->status === 'draft', 422, 'Hanya evaluasi berstatus Draft yang dapat dihapus.');

        $evidences = $selfEvaluation->results()
            ->with('evidences:id,self_evaluation_result_id,file_path,storage_disk')
            ->get()
            ->flatMap(fn ($result) => $result->evidences)
            ->all();

        DB::transaction(fn () => $selfEvaluation->delete());

        foreach ($evidences as $evidence) {
            $this->deleteStoredEvidence($evidence->file_path, $evidence->storage_disk);
        }

        return response()->json(['message' => 'Evaluasi diri berhasil dihapus.']);
    }

    public function saveResult(Request $request, SelfEvaluation $selfEvaluation)
    {
        $this->assertEvaluationAccess($request, $selfEvaluation, true);
        abort_unless(in_array($selfEvaluation->status, ['draft', 'in_progress', 'returned'], true), 422, 'Hasil evaluasi tidak dapat diubah pada status saat ini.');

        $data = $request->validate([
            'standard_indicator_id' => ['required', 'exists:standard_indicators,id'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'achievement_status' => ['required', Rule::in(['not_achieved', 'partially_achieved', 'achieved', 'exceeded'])],
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'narrative' => ['nullable', 'string'],
            'strengths' => ['nullable', 'string'],
            'weaknesses' => ['nullable', 'string'],
            'follow_up_plan' => ['nullable', 'string'],
        ]);

        $indicatorBelongsToInstitution = StandardIndicator::whereKey($data['standard_indicator_id'])
            ->whereHas('standard', fn ($q) => $q->where('institution_id', $selfEvaluation->institution_id))
            ->exists();
        abort_unless($indicatorBelongsToInstitution, 422, 'Indikator standar tidak termasuk dalam institusi evaluasi ini.');

        if (!empty($data['unit_id'])) {
            $unitBelongsToInstitution = Unit::where('institution_id', $selfEvaluation->institution_id)->whereKey($data['unit_id'])->exists();
            abort_unless($unitBelongsToInstitution, 422, 'Unit kerja tidak termasuk dalam institusi evaluasi ini.');
            if ($selfEvaluation->scope_type === 'unit') {
                abort_unless((int) $selfEvaluation->scope_id === (int) $data['unit_id'], 422, 'Penilaian harus menggunakan unit kerja yang menjadi lingkup evaluasi.');
            }
        }

        $result = SelfEvaluationResult::updateOrCreate(
            [
                'self_evaluation_id' => $selfEvaluation->id,
                'standard_indicator_id' => $data['standard_indicator_id'],
                'unit_id' => $data['unit_id'] ?? null,
            ],
            [...$data, 'evaluated_by' => $request->user()->id]
        );

        return response()->json($result->load(['indicator', 'unit', 'evidences']), 201);
    }

    public function destroyResult(Request $request, SelfEvaluation $selfEvaluation, SelfEvaluationResult $result)
    {
        $this->assertEvaluationAccess($request, $selfEvaluation, true);
        abort_unless($result->self_evaluation_id === $selfEvaluation->id, 404);
        abort_unless(in_array($selfEvaluation->status, ['draft', 'in_progress', 'returned'], true), 422, 'Penilaian tidak dapat dihapus pada status evaluasi saat ini.');

        $evidences = $result->evidences()->get();

        DB::transaction(fn () => $result->delete());

        foreach ($evidences as $evidence) {
            $this->deleteStoredEvidence($evidence->file_path, $evidence->storage_disk);
        }

        return response()->json(['message' => 'Penilaian indikator berhasil dihapus.']);
    }

    public function uploadEvidence(Request $request, SelfEvaluation $selfEvaluation, SelfEvaluationResult $result)
    {
        $this->assertEvaluationAccess($request, $selfEvaluation, true);
        abort_unless($result->self_evaluation_id === $selfEvaluation->id, 404);
        abort_unless(in_array($selfEvaluation->status, ['draft', 'in_progress', 'returned'], true), 422, 'Bukti tidak dapat ditambahkan pada status saat ini.');

        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $file = $data['file'];
        $originalName = $this->safeEvidenceFilename($file->getClientOriginalName());

        if (config('google_drive.enabled')) {
            $folderId = config('google_drive.evaluasi_folder_id');

            abort_unless($folderId, 500, 'Folder Google Drive Evaluasi Diri belum dikonfigurasi.');

            $uploaded = app(\App\Services\GoogleDriveStorage::class)
                ->upload($file, $folderId, $originalName);

            $path = $uploaded['id'];
            $storageDisk = 'google';
            $mimeType = $uploaded['mime_type'] ?: $file->getMimeType();
            $fileSize = $uploaded['size'] ?: $file->getSize();
        } else {
            $path = $file->store("self-evaluations/{$selfEvaluation->id}", 'local');
            $storageDisk = 'local';
            $mimeType = $file->getMimeType();
            $fileSize = $file->getSize();
        }

        $evidence = $result->evidences()->create([
            'file_path' => $path,
            'storage_disk' => $storageDisk,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'description' => $data['description'] ?? null,
            'uploaded_by' => $request->user()->id,
        ]);

        return response()->json($evidence->makeHidden('file_path'), 201);
    }

    public function downloadEvidence(Request $request, SelfEvaluation $selfEvaluation, SelfEvaluationEvidence $evidence)
{
    $this->assertEvaluationAccess($request, $selfEvaluation);

    abort_unless(
        $evidence->result()
            ->where('self_evaluation_id', $selfEvaluation->id)
            ->exists(),
        404
    );

    return $this->downloadStoredEvidence(
        $evidence,
        $request->boolean('inline')
    );
}
    public function destroyEvidence(Request $request, SelfEvaluation $selfEvaluation, SelfEvaluationEvidence $evidence)
    {
        $this->assertEvaluationAccess($request, $selfEvaluation, true);
        abort_unless(in_array($selfEvaluation->status, ['draft', 'in_progress', 'returned'], true), 422, 'Bukti hanya dapat dihapus ketika evaluasi masih dapat diperbaiki.');
        abort_unless($evidence->result()->where('self_evaluation_id', $selfEvaluation->id)->exists(), 404);

        DB::transaction(fn () => $evidence->delete());

        $this->deleteStoredEvidence($evidence->file_path, $evidence->storage_disk);

        return response()->json(['message' => 'Bukti pendukung berhasil dihapus.']);
    }

    public function submit(Request $request, SelfEvaluation $selfEvaluation)
    {
        $this->assertEvaluationAccess($request, $selfEvaluation, true);
        abort_unless(in_array($selfEvaluation->status, ['draft', 'in_progress', 'returned'], true), 422, 'Evaluasi tidak dapat diajukan pada status saat ini.');
        abort_if(!$selfEvaluation->results()->exists(), 422, 'Isi minimal satu hasil evaluasi sebelum mengajukan.');

        $selfEvaluation->update([
            'status' => 'submitted',
            'submitted_at' => now(),
            'reviewed_by' => null,
            'reviewed_at' => null,
            'review_notes' => null,
        ]);

        return response()->json(['message' => 'Evaluasi diri berhasil diajukan untuk ditinjau.', 'data' => $selfEvaluation->fresh()]);
    }

    public function review(Request $request, SelfEvaluation $selfEvaluation)
    {
        abort_unless($this->isGlobalReader($request->user()), 403, 'Hanya Admin SPMI, Reviewer, atau Super Admin yang dapat meninjau evaluasi diri.');
        $this->assertEvaluationAccess($request, $selfEvaluation);
        abort_unless($selfEvaluation->status === 'submitted', 422, 'Hanya evaluasi yang diajukan yang dapat ditinjau.');
        abort_if((int) $selfEvaluation->created_by === (int) $request->user()->id, 403, 'Pembuat evaluasi diri tidak boleh meninjau evaluasinya sendiri.');

        $data = $request->validate([
            'decision' => ['required', Rule::in(['verified', 'returned'])],
            'review_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($data['decision'] === 'returned') {
            validator($data, ['review_notes' => ['required', 'string', 'min:5']])->validate();
        }

        $selfEvaluation->update([
            'status' => $data['decision'],
            'review_notes' => $data['review_notes'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return response()->json(['message' => 'Hasil tinjauan berhasil disimpan.', 'data' => $selfEvaluation->fresh()]);
    }


private function deleteStoredEvidence(?string $path, ?string $disk = 'local'): void
{
    if (!$path) {
        return;
    }

    if ($disk === 'google') {
        app(\App\Services\GoogleDriveStorage::class)->trash($path);
        return;
    }

    Storage::disk($disk ?: 'local')->delete($path);
}

private function downloadStoredEvidence($evidence, bool $inline = false)
{
    $filename = $this->safeEvidenceFilename($evidence->original_name);
    $disk = $evidence->storage_disk ?: 'local';
    $mimeType = $evidence->mime_type ?: 'application/octet-stream';

    if ($inline) {
        $previewableTypes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
        ];

        abort_unless(
            in_array(strtolower($mimeType), $previewableTypes, true),
            415,
            'Jenis dokumen ini tidak dapat ditampilkan langsung. Silakan unduh.'
        );
    }

    if ($disk === 'google') {
        $downloaded = app(\App\Services\GoogleDriveStorage::class)
            ->download($evidence->file_path);

        $contents = $downloaded['stream'];
    } else {
        abort_unless(
            Storage::disk($disk)->exists($evidence->file_path),
            404
        );

        $contents = Storage::disk($disk)->get($evidence->file_path);
    }

    $disposition = $inline ? 'inline' : 'attachment';

    return response($contents, 200, [
        'Content-Type' => $mimeType,
        'Content-Disposition' => $disposition . '; filename="' . addcslashes($filename, '"\\') . '"; filename*=UTF-8\'\'' . rawurlencode($filename),
        'X-Content-Type-Options' => 'nosniff',
        'Cache-Control' => 'private, no-store',
    ]);
}


    private function safeEvidenceFilename(?string $filename): string
    {
        $filename = str_replace('\\', '/', (string) $filename);
        $filename = basename($filename);
        $filename = preg_replace('/[\\x00-\\x1F\\x7F]/', '', $filename) ?? '';
        $filename = preg_replace('/[<>:"|?*]/', '_', $filename) ?? '';
        $filename = trim($filename, " .\\t\\n\\r\\0\\x0B");
        $filename = mb_substr($filename, 0, 180);

        return $filename !== '' ? $filename : 'bukti-dokumen';
    }
}
