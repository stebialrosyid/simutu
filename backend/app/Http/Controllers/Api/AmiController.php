<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AmiCycle;
use App\Models\AmiAssignment;
use App\Models\AmiChecklistItem;
use App\Models\AmiFinding;
use App\Models\AmiEvidence;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\Unit;
use App\Models\User;
use App\Models\SelfEvaluation;
use App\Models\SelfEvaluationResult;
use App\Models\SelfEvaluationEvidence;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AmiController extends Controller
{
    private function cycleAllowsAuditChanges(AmiAssignment $assignment): bool
    {
        return $assignment->cycle()->where('status', 'in_progress')->exists();
    }

    private function cycleAllowsFollowupChanges(AmiAssignment $assignment): bool
    {
        return $assignment->cycle()->whereIn('status', ['in_progress', 'completed'])->exists();
    }

    private function isAmiAdministrator(User $user): bool
    {
        return $user->hasRole('Super Admin') || $user->hasRole('Admin SPMI');
    }

    private function canViewAllAmi(User $user): bool
    {
        return $this->isAmiAdministrator($user) || $user->hasRole('Reviewer');
    }

    private function isReviewer(User $user): bool
    {
        return $user->hasRole('Super Admin') || $user->hasRole('Reviewer');
    }

    private function isAuditorOn(User $user, AmiAssignment $assignment): bool
    {
        return $assignment->auditors()->where('users.id', $user->id)->exists();
    }

    private function isAuditeeFor(User $user, AmiAssignment $assignment): bool
    {
        $assignment->loadMissing(['cycle', 'studyProgram']);
        return DB::table('user_ami_scopes')->where('user_id', $user->id)->get()->contains(function ($scope) use ($assignment) {
            return match ($scope->auditee_type) {
                'institution' => (int) $scope->auditee_id === (int) $assignment->cycle->institution_id,
                'faculty' => (int) $scope->auditee_id === (int) ($assignment->faculty_id ?? $assignment->studyProgram?->faculty_id),
                'study_program' => (int) $scope->auditee_id === (int) $assignment->study_program_id,
                'unit' => (int) $scope->auditee_id === (int) $assignment->unit_id,
                default => false,
            };
        });
    }

    private function assertAssignmentView(User $user, AmiAssignment $assignment): void
    {
        if ($this->canViewAllAmi($user) || ($user->hasRole('Auditor') && $this->isAuditorOn($user, $assignment))
            || ($user->hasRole('Auditee') && $this->isAuditeeFor($user, $assignment))) {
            return;
        }
        abort(403, 'Anda tidak memiliki akses ke penugasan AMI ini.');
    }

    private function assertAuditor(User $user, AmiAssignment $assignment): void
    {
        if ($user->hasRole('Super Admin')) return;
        if (!$user->hasRole('Auditor') || !$this->isAuditorOn($user, $assignment)) {
            abort(403, 'Hanya auditor yang ditugaskan yang dapat mengisi instrumen audit ini.');
        }
    }

    private function assertAuditee(User $user, AmiFinding $finding): void
    {
        if ($user->hasRole('Super Admin')) return;
        if (!$user->hasRole('Auditee') || !$this->isAuditeeFor($user, $finding->assignment)) {
            abort(403, 'Akun ini tidak memiliki ruang lingkup untuk menindaklanjuti temuan tersebut.');
        }
        if ($finding->action_owner_id && (int) $finding->action_owner_id !== (int) $user->id) {
            abort(403, 'Tindak lanjut temuan ini ditetapkan kepada pengguna lain.');
        }
    }

    private function assertReviewerForAssignment(User $user, AmiAssignment $assignment): void
    {
        if ($user->hasRole('Super Admin')) return;
        if (!$this->isReviewer($user) || $this->isAuditorOn($user, $assignment)) {
            abort(403, 'Reviewer tidak boleh meninjau penugasan yang menjadi tanggung jawab auditnya sendiri.');
        }
    }

    private function visibleAssignmentIds(User $user)
    {
        if ($this->canViewAllAmi($user)) return null;
        return AmiAssignment::with(['cycle', 'studyProgram'])->get()
            ->filter(fn ($assignment) => ($user->hasRole('Auditor') && $this->isAuditorOn($user, $assignment))
                || ($user->hasRole('Auditee') && $this->isAuditeeFor($user, $assignment)))
            ->pluck('id');
    }

    private function applySelfEvaluationScopeFilter($query, AmiAssignment $assignment): void
    {
        if ($assignment->auditee_type === 'institution') return;

        $query->where(function ($scope) use ($assignment) {
            $scope->where('scope_type', 'institution');

            if ($assignment->auditee_type === 'faculty' && $assignment->faculty_id) {
                $programIds = StudyProgram::where('faculty_id', $assignment->faculty_id)->pluck('id')->all();
                $scope->orWhere(fn ($q) => $q->where('scope_type', 'faculty')->where('scope_id', $assignment->faculty_id));
                if ($programIds) {
                    $scope->orWhere(fn ($q) => $q->where('scope_type', 'study_program')->whereIn('scope_id', $programIds));
                }
            } elseif ($assignment->auditee_type === 'study_program' && $assignment->study_program_id) {
                $facultyId = StudyProgram::whereKey($assignment->study_program_id)->value('faculty_id');
                if ($facultyId) {
                    $scope->orWhere(fn ($q) => $q->where('scope_type', 'faculty')->where('scope_id', $facultyId));
                }
                $scope->orWhere(fn ($q) => $q->where('scope_type', 'study_program')->where('scope_id', $assignment->study_program_id));
            } elseif ($assignment->auditee_type === 'unit' && $assignment->unit_id) {
                $scope->orWhere(fn ($q) => $q->where('scope_type', 'unit')->where('scope_id', $assignment->unit_id));
            }
        });
    }

    private function selfEvaluationScopeMatchesAssignment(SelfEvaluation $evaluation, AmiAssignment $assignment): bool
    {
        if ((int) $evaluation->institution_id !== (int) $assignment->cycle->institution_id) return false;
        if ($assignment->auditee_type === 'institution' || $evaluation->scope_type === 'institution') return true;

        if ($assignment->auditee_type === 'faculty' && $assignment->faculty_id) {
            if ($evaluation->scope_type === 'faculty') return (int) $evaluation->scope_id === (int) $assignment->faculty_id;
            return $evaluation->scope_type === 'study_program'
                && StudyProgram::whereKey($evaluation->scope_id)->where('faculty_id', $assignment->faculty_id)->exists();
        }

        if ($assignment->auditee_type === 'study_program' && $assignment->study_program_id) {
            if ($evaluation->scope_type === 'study_program') return (int) $evaluation->scope_id === (int) $assignment->study_program_id;
            $facultyId = StudyProgram::whereKey($assignment->study_program_id)->value('faculty_id');
            return $evaluation->scope_type === 'faculty' && (int) $evaluation->scope_id === (int) $facultyId;
        }

        return $assignment->auditee_type === 'unit'
            && $evaluation->scope_type === 'unit'
            && (int) $evaluation->scope_id === (int) $assignment->unit_id;
    }

    private function assertCycleView(User $user, AmiCycle $cycle): void
    {
        if ($this->canViewAllAmi($user)) return;
        $visible = $cycle->assignments()->with('studyProgram')->get()
            ->contains(fn ($assignment) => ($user->hasRole('Auditor') && $this->isAuditorOn($user, $assignment))
                || ($user->hasRole('Auditee') && $this->isAuditeeFor($user, $assignment)));
        if (!$visible) abort(403, 'Anda tidak memiliki akses ke periode AMI ini.');
    }

    public function options(Request $request)
    {
        $user = $request->user();
        $canManage = $this->isAmiAdministrator($user);
        $visibleUsers = $canManage ? User::where('is_active', true) : User::where('is_active', true)->whereKey($user->id);
        return response()->json([
            'faculties' => $canManage ? Faculty::select('id', 'code', 'name')->orderBy('name')->get() : [],
            'study_programs' => $canManage ? StudyProgram::select('id', 'faculty_id', 'code', 'name')->with('faculty:id,name')->orderBy('name')->get() : [],
            'units' => $canManage ? Unit::select('id', 'code', 'name')->orderBy('name')->get() : [],
            'users' => (clone $visibleUsers)->select('id', 'name')->orderBy('name')->get(),
            'auditors' => $canManage ? User::where('is_active', true)->whereHas('roles', fn ($q) => $q->whereIn('name', ['Auditor', 'Super Admin']))->select('id', 'name')->orderBy('name')->get() : [],
        ]);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $visibleIds = $this->visibleAssignmentIds($user);
        $cycles = AmiCycle::query()
            ->when($visibleIds !== null, fn ($q) => $q->whereHas('assignments', fn ($a) => $a->whereIn('id', $visibleIds)))
            ->with(['institution:id,name', 'creator:id,name'])
            ->withCount(['assignments' => fn ($q) => $visibleIds === null ? $q : $q->whereIn('id', $visibleIds)])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest()
            ->paginate(min((int) $request->input('per_page', 20), 100));

        return response()->json($cycles);
    }

    public function findings(Request $request)
    {
        $user = $request->user();
        $visibleIds = $this->visibleAssignmentIds($user);
        $findings = AmiFinding::query()
            ->when($visibleIds !== null, fn ($q) => $q->whereIn('ami_assignment_id', $visibleIds))
            ->with([
                'assignment.cycle:id,code,title',
                'assignment.faculty:id,name',
                'assignment.studyProgram:id,name',
                'assignment.unit:id,name',
                'actionOwner:id,name',
                'verifier:id,name',
            ])
            ->withCount('evidences')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('finding_type'), fn ($q) => $q->where('finding_type', $request->string('finding_type')))
            ->orderByRaw("CASE WHEN due_date IS NULL THEN 1 ELSE 0 END")
            ->orderBy('due_date')
            ->latest()
            ->paginate(min((int) $request->input('per_page', 50), 100));

        return response()->json($findings);
    }

    public function storeCycle(Request $request)
    {
        $data = $request->validate([
            'institution_id' => ['required', 'exists:institutions,id'],
            'code' => ['required', 'string', 'max:40', Rule::unique('ami_cycles', 'code')->where('institution_id', $request->input('institution_id'))],
            'title' => ['required', 'string', 'max:200'],
            'academic_year' => ['nullable', 'string', 'max:20'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'scope' => ['nullable', 'string'],
            'objectives' => ['nullable', 'string'],
        ]);
        $data['created_by'] = $request->user()->id;
        $data['status'] = 'draft';

        $cycle = AmiCycle::create($data);
        return response()->json(['message' => 'Periode AMI berhasil dibuat.', 'data' => $cycle], 201);
    }

    public function report(Request $request, AmiCycle $amiCycle)
    {
        if (!$this->canViewAllAmi($request->user())) abort(403, 'Laporan siklus hanya dapat diakses Admin SPMI dan Reviewer.');
        $amiCycle->load([
            'institution:id,name',
            'assignments.faculty:id,name',
            'assignments.studyProgram:id,name',
            'assignments.unit:id,name',
            'assignments.checklistItems',
            'assignments.findings.actionOwner:id,name',
        ]);

        $assignments = $amiCycle->assignments;
        $findings = $assignments->flatMap(fn ($assignment) => $assignment->findings);
        $checklist = $assignments->flatMap(fn ($assignment) => $assignment->checklistItems);

        return response()->json([
            'cycle' => $amiCycle,
            'summary' => [
                'assignments_total' => $assignments->count(),
                'assignments_reviewed' => $assignments->where('status', 'reviewed')->count(),
                'indicators_total' => $checklist->count(),
                'indicators_assessed' => $checklist->where('assessment_status', '!=', 'not_assessed')->count(),
                'findings_total' => $findings->count(),
                'major_nc' => $findings->where('finding_type', 'major_nc')->count(),
                'minor_nc' => $findings->where('finding_type', 'minor_nc')->count(),
                'observations' => $findings->where('finding_type', 'observation')->count(),
                'good_practices' => $findings->where('finding_type', 'good_practice')->count(),
                'follow_up_verified' => $findings->whereIn('finding_type', ['major_nc', 'minor_nc', 'observation'])->where('status', 'verified')->count(),
                'follow_up_open' => $findings->whereIn('finding_type', ['major_nc', 'minor_nc', 'observation'])->whereIn('status', ['open', 'in_progress', 'submitted', 'rejected'])->count(),
                'follow_up_overdue' => $findings->filter(fn ($finding) => $finding->finding_type !== 'good_practice' && $finding->due_date && $finding->due_date->lt(today()) && !in_array($finding->status, ['verified', 'closed'], true))->count(),
            ],
            'assignments' => $assignments->map(fn ($assignment) => [
                'id' => $assignment->id,
                'auditee_type' => $assignment->auditee_type,
                'auditee_name' => $assignment->studyProgram?->name ?? $assignment->faculty?->name ?? $assignment->unit?->name ?? $amiCycle->institution->name,
                'status' => $assignment->status,
                'indicators_total' => $assignment->checklistItems->count(),
                'indicators_assessed' => $assignment->checklistItems->where('assessment_status', '!=', 'not_assessed')->count(),
                'findings_total' => $assignment->findings->count(),
            ])->values(),
            'findings' => $findings->values(),
        ]);
    }

    public function showCycle(Request $request, AmiCycle $amiCycle)
    {
        $this->assertCycleView($request->user(), $amiCycle);
        $amiCycle->load([
            'institution:id,name', 'creator:id,name',
            'assignments.faculty:id,name', 'assignments.studyProgram:id,name',
            'assignments.unit:id,name', 'assignments.leadAuditor:id,name',
        ])->loadCount('assignments');

        if (!$this->canViewAllAmi($request->user())) {
            $visibleAssignments = $amiCycle->assignments->filter(fn ($assignment) =>
                ($request->user()->hasRole('Auditor') && $this->isAuditorOn($request->user(), $assignment))
                || ($request->user()->hasRole('Auditee') && $this->isAuditeeFor($request->user(), $assignment))
            )->values();
            $amiCycle->setRelation('assignments', $visibleAssignments);
            $amiCycle->setAttribute('assignments_count', $visibleAssignments->count());
        }

        return response()->json(['data' => $amiCycle]);
    }

    public function updateCycleStatus(Request $request, AmiCycle $amiCycle)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['planned', 'in_progress', 'completed', 'closed'])],
        ]);
        $allowed = ['draft' => 'planned', 'planned' => 'in_progress', 'in_progress' => 'completed', 'completed' => 'closed'];
        if (($allowed[$amiCycle->status] ?? null) !== $data['status']) {
            return response()->json(['message' => 'Perubahan status periode AMI harus mengikuti urutan Draft, Terencana, Berlangsung, Selesai, lalu Ditutup.'], 422);
        }
        if ($data['status'] === 'in_progress' && !$amiCycle->assignments()->exists()) {
            return response()->json(['message' => 'Tambahkan minimal satu penugasan sebelum memulai AMI.'], 422);
        }
        if ($data['status'] === 'completed' && $amiCycle->assignments()->where('status', '!=', 'reviewed')->exists()) {
            return response()->json(['message' => 'Semua penugasan harus selesai ditinjau sebelum periode AMI dinyatakan selesai.'], 422);
        }
        if ($data['status'] === 'closed' && $amiCycle->assignments()->whereHas('findings', fn ($q) => $q
            ->whereIn('finding_type', ['major_nc', 'minor_nc', 'observation'])
            ->whereNotIn('status', ['verified', 'closed']))->exists()) {
            return response()->json(['message' => 'Periode belum dapat ditutup. Selesaikan dan verifikasi seluruh tindak lanjut ketidaksesuaian serta observasi terlebih dahulu.'], 422);
        }
        $amiCycle->status = $data['status'];
        if ($data['status'] === 'in_progress') $amiCycle->started_at = now();
        if (in_array($data['status'], ['completed', 'closed'], true)) $amiCycle->completed_at = now();
        $amiCycle->save();

        return response()->json(['message' => 'Status periode AMI diperbarui.', 'data' => $amiCycle]);
    }

    public function storeAssignment(Request $request, AmiCycle $amiCycle)
    {
        if (!in_array($amiCycle->status, ['draft', 'planned'], true)) {
            return response()->json(['message' => 'Penugasan hanya dapat ditambahkan pada periode Draft atau Terencana.'], 422);
        }

        $data = $request->validate([
            'auditee_type' => ['required', Rule::in(['institution', 'faculty', 'study_program', 'unit'])],
            'auditee_id' => ['required_unless:auditee_type,institution', 'nullable', 'integer'],
            'lead_auditor_id' => ['required', Rule::exists('users', 'id')->where('is_active', true)],
            'auditor_ids' => ['required', 'array', 'min:1'],
            'auditor_ids.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where('is_active', true)],
            'scope_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $eligibleAuditors = User::whereIn('id', $data['auditor_ids'])
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['Auditor', 'Super Admin']))
            ->count();
        if ($eligibleAuditors !== count($data['auditor_ids'])) {
            return response()->json(['message' => 'Tim audit hanya boleh berisi akun dengan peran Auditor atau Super Admin yang aktif.'], 422);
        }

        $facultyId = null; $programId = null; $unitId = null;
        if ($data['auditee_type'] === 'faculty') {
            $faculty = Faculty::where('institution_id', $amiCycle->institution_id)->findOrFail($data['auditee_id'] ?? 0);
            $facultyId = $faculty->id;
        } elseif ($data['auditee_type'] === 'study_program') {
            $program = StudyProgram::whereHas('faculty', fn ($q) => $q->where('institution_id', $amiCycle->institution_id))->findOrFail($data['auditee_id'] ?? 0);
            $programId = $program->id;
        } elseif ($data['auditee_type'] === 'unit') {
            $unit = Unit::where('institution_id', $amiCycle->institution_id)->findOrFail($data['auditee_id'] ?? 0);
            $unitId = $unit->id;
        }

        $duplicate = $amiCycle->assignments()
            ->where('auditee_type', $data['auditee_type'])
            ->when($facultyId, fn ($q) => $q->where('faculty_id', $facultyId))
            ->when($programId, fn ($q) => $q->where('study_program_id', $programId))
            ->when($unitId, fn ($q) => $q->where('unit_id', $unitId))
            ->when($data['auditee_type'] === 'institution', fn ($q) => $q->whereNull('faculty_id')->whereNull('study_program_id')->whereNull('unit_id'))
            ->exists();
        if ($duplicate) {
            return response()->json(['message' => 'Auditee tersebut sudah memiliki penugasan pada periode AMI ini.'], 422);
        }

        if (!in_array($data['lead_auditor_id'], $data['auditor_ids'], true)) {
            return response()->json(['message' => 'Ketua auditor harus termasuk dalam daftar anggota auditor.'], 422);
        }

        $assignment = DB::transaction(function () use ($amiCycle, $data, $facultyId, $programId, $unitId) {
            $assignment = $amiCycle->assignments()->create([
                'auditee_type' => $data['auditee_type'],
                'faculty_id' => $facultyId,
                'study_program_id' => $programId,
                'unit_id' => $unitId,
                'lead_auditor_id' => $data['lead_auditor_id'],
                'scope_note' => $data['scope_note'] ?? null,
                'status' => 'assigned',
            ]);
            $assignment->auditors()->sync(collect($data['auditor_ids'])->mapWithKeys(fn ($id) => [$id => ['role' => $id == $data['lead_auditor_id'] ? 'lead' : 'auditor']])->all());

            $standards = \App\Models\Standard::where('institution_id', $amiCycle->institution_id)
                ->where('status', 'active')
                ->with('activeVersion.indicators.mappings')
                ->get();
            $programCodes = [];
            if ($data['auditee_type'] === 'study_program' && $programId) {
                $programCodes = [StudyProgram::whereKey($programId)->value('code')];
            } elseif ($data['auditee_type'] === 'faculty' && $facultyId) {
                $programCodes = StudyProgram::where('faculty_id', $facultyId)->pluck('code')->all();
            }
            foreach ($standards as $standard) {
                $version = $standard->activeVersion;
                if (!$version) continue;
                foreach ($version->indicators as $indicator) {
                    $mappedPrograms = $indicator->mappings->pluck('study_program_code')->filter()->unique()->values()->all();
                    $hasGeneralMapping = $indicator->mappings->contains(fn ($mapping) => empty($mapping->study_program_code));
                    if ($programCodes && $mappedPrograms && !$hasGeneralMapping && !array_intersect($programCodes, $mappedPrograms)) continue;
                    $assignment->checklistItems()->create([
                        'standard_version_id' => $version->id,
                        'standard_indicator_id' => $indicator->id,
                        'standard_code' => $standard->code,
                        'indicator_code' => $indicator->code,
                        'indicator_statement' => $indicator->statement,
                    ]);
                }
            }
            return $assignment;
        });

        return response()->json([
            'message' => 'Penugasan auditor berhasil dibuat dan instrumen disalin dari standar aktif.',
            'data' => $assignment->load(['auditors:id,name', 'leadAuditor:id,name'])->loadCount('checklistItems'),
        ], 201);
    }

    public function showAssignment(Request $request, AmiAssignment $amiAssignment)
    {
        $this->assertAssignmentView($request->user(), $amiAssignment);
        $amiAssignment->load([
            'cycle:id,code,title,status,institution_id', 'faculty:id,name',
            'studyProgram:id,name', 'unit:id,name',
            'leadAuditor:id,name', 'auditors:id,name',
            'checklistItems.evidences.uploader:id,name',
            'findings.actionOwner:id,name', 'findings.verifier:id,name', 'findings.evidences.uploader:id,name',
        ]);
        $indicatorIds = $amiAssignment->checklistItems->pluck('standard_indicator_id')->filter()->unique();
        $evaluations = SelfEvaluationResult::whereIn('standard_indicator_id', $indicatorIds)
            ->whereHas('selfEvaluation', function ($q) use ($amiAssignment) {
                $q->where('institution_id', $amiAssignment->cycle->institution_id)
                    ->where('status', 'verified');
                $this->applySelfEvaluationScopeFilter($q, $amiAssignment);
            })
            ->with(['selfEvaluation:id,institution_id,scope_type,scope_id,title,period_start,period_end', 'evidences:id,self_evaluation_result_id,original_name'])
            ->latest()
            ->get()
            ->groupBy('standard_indicator_id');
        foreach ($amiAssignment->checklistItems as $item) {
            $item->setAttribute('latest_self_evaluation', $evaluations->get($item->standard_indicator_id)?->first());
        }
        return response()->json(['data' => $amiAssignment]);
    }

    public function assessChecklist(Request $request, AmiAssignment $amiAssignment, AmiChecklistItem $item)
    {
        $this->assertAuditor($request->user(), $amiAssignment);
        if ($item->ami_assignment_id !== $amiAssignment->id) abort(404);
        if (!$this->cycleAllowsAuditChanges($amiAssignment)) {
            return response()->json(['message' => 'Periode AMI tidak sedang berlangsung. Perubahan instrumen dikunci.'], 422);
        }
        if (!in_array($amiAssignment->status, ['assigned', 'in_progress'], true)) {
            return response()->json(['message' => 'Instrumen audit sudah dikirim dan tidak dapat diubah.'], 422);
        }
        $data = $request->validate([
            'assessment_status' => ['required', Rule::in(['compliant', 'minor_nc', 'major_nc', 'observation', 'good_practice', 'not_applicable'])],
            'auditor_notes' => ['nullable', 'string'],
            'evidence_summary' => ['nullable', 'string'],
        ]);
        $data['assessed_by'] = $request->user()->id;
        $data['assessed_at'] = now();
        $item->update($data);
        $amiAssignment->update(['status' => 'in_progress']);

        return response()->json(['message' => 'Hasil pemeriksaan indikator disimpan.', 'data' => $item]);
    }

    public function storeFinding(Request $request, AmiAssignment $amiAssignment)
    {
        $this->assertAuditor($request->user(), $amiAssignment);
        if (!$this->cycleAllowsAuditChanges($amiAssignment)) {
            return response()->json(['message' => 'Periode AMI tidak sedang berlangsung. Pencatatan temuan dikunci.'], 422);
        }
        if (!in_array($amiAssignment->status, ['assigned', 'in_progress'], true)) {
            return response()->json(['message' => 'Temuan hanya dapat ditambahkan saat audit berlangsung.'], 422);
        }
        $data = $request->validate([
            'ami_checklist_item_id' => ['nullable', 'exists:ami_checklist_items,id'],
            'finding_type' => ['required', Rule::in(['major_nc', 'minor_nc', 'observation', 'good_practice'])],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'requirement_reference' => ['nullable', 'string'],
        ]);
        if (!empty($data['ami_checklist_item_id']) && ! $amiAssignment->checklistItems()->whereKey($data['ami_checklist_item_id'])->exists()) {
            return response()->json(['message' => 'Indikator tidak termasuk dalam penugasan ini.'], 422);
        }
        $number = $amiAssignment->findings()->count() + 1;
        $data['finding_code'] = 'TEM-' . str_pad((string) $number, 3, '0', STR_PAD_LEFT);
        $data['created_by'] = $request->user()->id;
        $finding = $amiAssignment->findings()->create($data);

        return response()->json(['message' => 'Temuan audit berhasil dicatat.', 'data' => $finding], 201);
    }

    public function updateFindingAction(Request $request, AmiFinding $amiFinding)
    {
        $this->assertAuditee($request->user(), $amiFinding);
        if (!$this->cycleAllowsFollowupChanges($amiFinding->assignment)) {
            return response()->json(['message' => 'Periode AMI tidak dapat menerima perubahan tindak lanjut pada status ini.'], 422);
        }
        if (!in_array($amiFinding->status, ['open', 'in_progress', 'rejected'], true)) {
            return response()->json(['message' => 'Tindak lanjut tidak dapat diubah pada status ini.'], 422);
        }
        $data = $request->validate([
            'root_cause' => ['nullable', 'string'],
            'corrective_action' => ['required', 'string'],
            'action_owner_id' => $request->user()->hasRole('Super Admin') ? ['required', 'exists:users,id'] : ['required', Rule::in([$request->user()->id])],
            'due_date' => ['required', 'date'],
            'status' => ['required', Rule::in(['in_progress', 'submitted'])],
        ]);
        $amiFinding->update($data);
        return response()->json(['message' => 'Rencana tindak lanjut berhasil disimpan.', 'data' => $amiFinding]);
    }

    public function verifyFinding(Request $request, AmiFinding $amiFinding)
    {
        $this->assertReviewerForAssignment($request->user(), $amiFinding->assignment);
        if ($amiFinding->action_owner_id === $request->user()->id && !$request->user()->hasRole('Super Admin')) abort(403, 'Penanggung jawab tindak lanjut tidak boleh memverifikasi tindak lanjutnya sendiri.');
        if (!$this->cycleAllowsFollowupChanges($amiFinding->assignment)) {
            return response()->json(['message' => 'Periode AMI tidak dapat menerima verifikasi pada status ini.'], 422);
        }
        if ($amiFinding->status !== 'submitted') {
            return response()->json(['message' => 'Temuan harus diajukan untuk verifikasi terlebih dahulu.'], 422);
        }
        if ($amiFinding->finding_type !== 'good_practice' && !$amiFinding->evidences()->exists()) {
            return response()->json(['message' => 'Verifikasi belum dapat dilakukan. Unggah minimal satu bukti tindak lanjut terlebih dahulu.'], 422);
        }
        $data = $request->validate([
            'decision' => ['required', Rule::in(['verified', 'rejected'])],
            'verification_notes' => ['required', 'string', 'min:5'],
        ]);
        $amiFinding->update([
            'status' => $data['decision'],
            'verification_notes' => $data['verification_notes'],
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);
        return response()->json(['message' => 'Hasil verifikasi tindak lanjut disimpan.', 'data' => $amiFinding]);
    }

    public function uploadChecklistEvidence(Request $request, AmiAssignment $amiAssignment, AmiChecklistItem $item)
    {
        $this->assertAuditor($request->user(), $amiAssignment);
        if ($item->ami_assignment_id !== $amiAssignment->id) abort(404);
        if (!$this->cycleAllowsAuditChanges($amiAssignment)) {
            return response()->json(['message' => 'Periode AMI tidak sedang berlangsung. Unggah bukti dikunci.'], 422);
        }
        if (!in_array($amiAssignment->status, ['assigned', 'in_progress'], true)) {
            return response()->json(['message' => 'Bukti instrumen tidak dapat ditambah setelah audit dikirim.'], 422);
        }
        $request->validate(['file' => ['required', 'file', 'max:20480', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png']]);
        $file = $request->file('file');
        $originalName = $this->safeEvidenceFilename($file->getClientOriginalName());

        if (config('google_drive.enabled')) {
            $folderId = config('google_drive.ami_folder_id');
            abort_unless($folderId, 500, 'Folder Google Drive AMI belum dikonfigurasi.');

            $uploaded = app(\App\Services\GoogleDriveStorage::class)
                ->upload($file, $folderId, $originalName);

            $path = $uploaded['id'];
            $storageDisk = 'google';
            $mimeType = $uploaded['mime_type'] ?: $file->getMimeType();
            $fileSize = $uploaded['size'] ?: $file->getSize();
        } else {
            $path = $file->store('ami/evidences', 'local');
            $storageDisk = 'local';
            $mimeType = $file->getMimeType();
            $fileSize = $file->getSize();
        }

        $evidence = $item->evidences()->create([
            'file_path' => $path,
            'storage_disk' => $storageDisk,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'uploaded_by' => $request->user()->id,
        ]);
        return response()->json(['message' => 'Bukti audit berhasil diunggah.', 'data' => $evidence], 201);
    }

    public function uploadFindingEvidence(Request $request, AmiFinding $amiFinding)
    {
        $this->assertAuditee($request->user(), $amiFinding);
        if (!$this->cycleAllowsFollowupChanges($amiFinding->assignment)) {
            return response()->json(['message' => 'Periode AMI tidak dapat menerima unggahan bukti tindak lanjut pada status ini.'], 422);
        }
        if (!in_array($amiFinding->status, ['open', 'in_progress', 'submitted', 'rejected'], true)) {
            return response()->json(['message' => 'Bukti tindak lanjut tidak dapat diubah pada status ini.'], 422);
        }
        $request->validate(['file' => ['required', 'file', 'max:20480', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png']]);
        $file = $request->file('file');
        $originalName = $this->safeEvidenceFilename($file->getClientOriginalName());

        if (config('google_drive.enabled')) {
            $folderId = config('google_drive.ami_folder_id');
            abort_unless($folderId, 500, 'Folder Google Drive AMI belum dikonfigurasi.');

            $uploaded = app(\App\Services\GoogleDriveStorage::class)
                ->upload($file, $folderId, $originalName);

            $path = $uploaded['id'];
            $storageDisk = 'google';
            $mimeType = $uploaded['mime_type'] ?: $file->getMimeType();
            $fileSize = $uploaded['size'] ?: $file->getSize();
        } else {
            $path = $file->store('ami/evidences', 'local');
            $storageDisk = 'local';
            $mimeType = $file->getMimeType();
            $fileSize = $file->getSize();
        }

        $evidence = $amiFinding->evidences()->create([
            'file_path' => $path,
            'storage_disk' => $storageDisk,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'uploaded_by' => $request->user()->id,
        ]);
        return response()->json(['message' => 'Bukti tindak lanjut berhasil diunggah.', 'data' => $evidence], 201);
    }

    public function destroyFindingEvidence(Request $request, AmiFinding $amiFinding, AmiEvidence $amiEvidence)
    {
        $user = $request->user();
        $this->assertAuditee($user, $amiFinding);

        abort_unless(
            $amiEvidence->evidenceable_type === AmiFinding::class
                && (int) $amiEvidence->evidenceable_id === (int) $amiFinding->id,
            404
        );

        if (!$this->cycleAllowsFollowupChanges($amiFinding->assignment)) {
            return response()->json(['message' => 'Periode AMI tidak dapat mengubah bukti tindak lanjut pada status ini.'], 422);
        }

        if (!in_array($amiFinding->status, ['open', 'in_progress', 'submitted', 'rejected'], true)) {
            return response()->json(['message' => 'Bukti tindak lanjut tidak dapat dihapus pada status ini.'], 422);
        }

        abort_unless(
            $user->hasRole('Super Admin')
                || (int) $amiEvidence->uploaded_by === (int) $user->id,
            403,
            'Anda hanya dapat menghapus bukti tindak lanjut yang Anda unggah.'
        );

        DB::transaction(fn () => $amiEvidence->delete());
        $this->deleteStoredEvidence($amiEvidence->file_path, $amiEvidence->storage_disk);

        return response()->json(['message' => 'Bukti tindak lanjut berhasil dihapus.']);
    }

    public function downloadSelfEvaluationEvidenceForAudit(Request $request, SelfEvaluationEvidence $evidence)
    {
        $evidence->load('result.selfEvaluation');
        $evaluation = $evidence->result?->selfEvaluation;
        $indicatorId = $evidence->result?->standard_indicator_id;
        if (!$evidence->result || !$evaluation || $evaluation->status !== 'verified') abort(404);

        $visibleIds = $this->visibleAssignmentIds($request->user());
        $assignments = AmiAssignment::with('cycle')
            ->when($visibleIds !== null, fn ($q) => $q->whereIn('id', $visibleIds))
            ->get();
        $hasAccess = $indicatorId && $assignments->contains(function ($assignment) use ($indicatorId, $evaluation) {
            return $assignment->checklistItems()->where('standard_indicator_id', $indicatorId)->exists()
                && $this->selfEvaluationScopeMatchesAssignment($evaluation, $assignment);
        });
        if (!$hasAccess) abort(403, 'Bukti evaluasi diri ini tidak termasuk ruang lingkup audit Anda.');
        return $this->downloadStoredEvidence($evidence, $request->boolean('inline'));
    }

    public function downloadEvidence(Request $request, AmiEvidence $amiEvidence)
    {
        if (!in_array($amiEvidence->evidenceable_type, [AmiChecklistItem::class, AmiFinding::class], true)) abort(404);
        $amiEvidence->load('evidenceable');
        $parent = $amiEvidence->evidenceable;
        if (!$parent) abort(404);
        $assignment = $parent instanceof AmiChecklistItem ? $parent->assignment : $parent->assignment;
        $this->assertAssignmentView($request->user(), $assignment);
        return $this->downloadStoredEvidence($amiEvidence, $request->boolean('inline'));
    }

    public function submitAssignment(Request $request, AmiAssignment $amiAssignment)
    {
        $this->assertAuditor($request->user(), $amiAssignment);
        if (!$this->cycleAllowsAuditChanges($amiAssignment)) {
            return response()->json(['message' => 'Periode AMI tidak sedang berlangsung. Pengiriman hasil audit dikunci.'], 422);
        }
        if ($amiAssignment->checklistItems()->where('assessment_status', 'not_assessed')->exists()) {
            return response()->json(['message' => 'Semua indikator instrumen harus diperiksa sebelum audit dikirim.'], 422);
        }
        if (!$amiAssignment->checklistItems()->exists()) {
            return response()->json(['message' => 'Instrumen audit kosong. Pastikan standar aktif dan memiliki indikator.'], 422);
        }
        $amiAssignment->update(['status' => 'submitted', 'submitted_at' => now()]);
        return response()->json(['message' => 'Hasil audit berhasil dikirim untuk ditinjau.', 'data' => $amiAssignment]);
    }

    public function reviewAssignment(Request $request, AmiAssignment $amiAssignment)
    {
        $this->assertReviewerForAssignment($request->user(), $amiAssignment);
        if (!$this->cycleAllowsAuditChanges($amiAssignment)) {
            return response()->json(['message' => 'Periode AMI tidak sedang berlangsung. Peninjauan hasil audit dikunci.'], 422);
        }
        if ($amiAssignment->status !== 'submitted') {
            return response()->json(['message' => 'Hanya hasil audit yang sudah dikirim yang dapat ditinjau.'], 422);
        }
        $request->validate(['decision' => ['required', Rule::in(['reviewed'])]]);
        $amiAssignment->update(['status' => 'reviewed', 'reviewed_at' => now()]);
        return response()->json(['message' => 'Hasil audit telah ditinjau.', 'data' => $amiAssignment]);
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
