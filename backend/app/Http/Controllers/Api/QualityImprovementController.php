<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AmiFinding;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\Unit;
use App\Models\User;
use App\Models\QualityImprovementProgram;
use App\Models\QualityImprovementEvidence;
use App\Services\GoogleDriveStorage;
use App\Models\RtmAction;
use App\Models\SelfEvaluation;
use App\Models\StandardIndicator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class QualityImprovementController extends Controller
{
    private function isGlobalReader(User $user): bool
    {
        return $user->hasRole('Super Admin') || $user->hasRole('Admin SPMI')
            || $user->hasRole('Reviewer') || $user->hasRole('Auditor');
    }

    private function userHasProgramScope(User $user, string $type, ?int $id, int $institutionId): bool
    {
        if ($this->isGlobalReader($user)) return true;
        if (!$user->hasRole('Auditee')) return false;
        $scopes = DB::table('user_ami_scopes')->where('user_id', $user->id)->get();
        foreach ($scopes as $scope) {
            if ($scope->auditee_type === 'institution' && (int) $scope->auditee_id === $institutionId) return true;
            if ($type === 'institution') continue;
            if ($scope->auditee_type === $type && (int) $scope->auditee_id === (int) $id) return true;
            if ($scope->auditee_type === 'faculty' && $type === 'study_program'
                && StudyProgram::whereKey($id)->where('faculty_id', $scope->auditee_id)->exists()) return true;
        }
        return false;
    }

    private function assertProgramReadAccess(Request $request, QualityImprovementProgram $program): void
    {
        abort_unless($this->userHasProgramScope(
            $request->user(), $program->scope_type ?: 'institution',
            $program->scope_id ? (int) $program->scope_id : null, (int) $program->institution_id
        ), 403, 'Program peningkatan mutu ini berada di luar ruang lingkup akun Anda.');
    }

    private function scopedProgramsQuery(User $user)
    {
        $query = QualityImprovementProgram::query();
        if ($this->isGlobalReader($user)) return $query;
        $scopes = DB::table('user_ami_scopes')->where('user_id', $user->id)->get();
        if (!$user->hasRole('Auditee') || $scopes->isEmpty()) return $query->whereRaw('1 = 0');
        return $query->where(function ($outer) use ($scopes) {
            foreach ($scopes as $scope) {
                if ($scope->auditee_type === 'institution') {
                    $outer->orWhere('institution_id', $scope->auditee_id);
                } elseif ($scope->auditee_type === 'faculty') {
                    $programIds = StudyProgram::where('faculty_id', $scope->auditee_id)->pluck('id')->all();
                    $outer->orWhere(fn ($q) => $q->where('scope_type', 'faculty')->where('scope_id', $scope->auditee_id));
                    if ($programIds) $outer->orWhere(fn ($q) => $q->where('scope_type', 'study_program')->whereIn('scope_id', $programIds));
                } else {
                    $outer->orWhere(fn ($q) => $q->where('scope_type', $scope->auditee_type)->where('scope_id', $scope->auditee_id));
                }
            }
        });
    }

    private function validateProgramScope(array $data): array
    {
        $type = $data['scope_type'] ?? 'institution';
        $id = $data['scope_id'] ?? null;
        $institutionId = (int) $data['institution_id'];
        if ($type === 'institution') {
            $data['scope_type'] = 'institution';
            $data['scope_id'] = null;
            return $data;
        }
        abort_if(!$id, 422, 'Pilih ruang lingkup program terlebih dahulu.');
        $valid = match ($type) {
            'faculty' => Faculty::where('institution_id', $institutionId)->whereKey($id)->exists(),
            'study_program' => StudyProgram::whereHas('faculty', fn ($q) => $q->where('institution_id', $institutionId))->whereKey($id)->exists(),
            'unit' => Unit::where('institution_id', $institutionId)->whereKey($id)->exists(),
            default => false,
        };
        abort_unless($valid, 422, 'Ruang lingkup program bukan bagian dari institusi yang dipilih.');
        $data['scope_type'] = $type;
        $data['scope_id'] = (int) $id;
        return $data;
    }

    public function options(Request $request)
    {
        $user = $request->user();
        $institutionIds = null;
        if (!$this->isGlobalReader($user)) {
            $scopes = DB::table('user_ami_scopes')->where('user_id', $user->id)->get();
            $institutionIds = $scopes->where('auditee_type', 'institution')->pluck('auditee_id')->map(fn ($id) => (int) $id)->all();
            $facultyIds = $scopes->where('auditee_type', 'faculty')->pluck('auditee_id')->all();
            $unitIds = $scopes->where('auditee_type', 'unit')->pluck('auditee_id')->all();
            $programIds = $scopes->where('auditee_type', 'study_program')->pluck('auditee_id')->all();
            if ($facultyIds) {
                $facultyInstitutionIds = Faculty::whereIn('id', $facultyIds)->pluck('institution_id')->all();
                $institutionIds = array_merge($institutionIds, $facultyInstitutionIds);
            }
            if ($unitIds) {
                $unitInstitutionIds = Unit::whereIn('id', $unitIds)->pluck('institution_id')->all();
                $institutionIds = array_merge($institutionIds, $unitInstitutionIds);
            }
            if ($programIds) {
                $programInstitutionIds = StudyProgram::whereIn('id', $programIds)
                    ->with('faculty:id,institution_id')->get()->pluck('faculty.institution_id')->all();
                $institutionIds = array_merge($institutionIds, $programInstitutionIds);
            }
            $institutionIds = array_values(array_unique($institutionIds));
        }

        $institutions = DB::table('institutions')->select('id', 'name')->orderBy('name')
            ->when($institutionIds !== null, fn ($q) => $q->whereIn('id', $institutionIds))->get();
        $standards = DB::table('standards')->whereIn('status', ['active', 'draft'])
            ->when($institutionIds !== null, fn ($q) => $q->whereIn('institution_id', $institutionIds))
            ->select('id', 'code', 'title')->orderBy('code')->get();
        $findings = AmiFinding::with('assignment.cycle:id,code,institution_id')
            ->whereIn('status', ['open', 'in_progress', 'submitted', 'rejected'])
            ->when($institutionIds !== null, fn ($q) => $q->whereHas('assignment.cycle', fn ($c) => $c->whereIn('institution_id', $institutionIds)))
            ->latest()->get()->map(fn ($item) => [
                'id' => $item->id, 'type' => 'ami_finding', 'code' => $item->finding_code,
                'title' => $item->title, 'institution_id' => $item->assignment?->cycle?->institution_id,
            ]);
        $rtmActions = RtmAction::with('meeting:id,code,institution_id')
            ->whereNotIn('status', ['cancelled'])
            ->when($institutionIds !== null, fn ($q) => $q->whereHas('meeting', fn ($m) => $m->whereIn('institution_id', $institutionIds)))
            ->latest()->get()->map(fn ($item) => [
                'id' => $item->id, 'type' => 'rtm_action', 'code' => $item->meeting?->code,
                'title' => $item->title, 'institution_id' => $item->meeting?->institution_id,
            ]);
        $evaluations = SelfEvaluation::query()->select('id', 'title', 'institution_id')
            ->when($institutionIds !== null, fn ($q) => $q->whereIn('institution_id', $institutionIds))
            ->latest()->get()->map(fn ($item) => [
                'id' => $item->id, 'type' => 'self_evaluation', 'code' => 'ED-' . $item->id,
                'title' => $item->title, 'institution_id' => $item->institution_id,
            ]);

        return response()->json([
            'institutions' => $institutions,
            'faculties' => DB::table('faculties')->select('id', 'institution_id', 'code', 'name')
                ->when($institutionIds !== null, fn ($q) => $q->whereIn('institution_id', $institutionIds))
                ->orderBy('name')->get(),
            'study_programs' => DB::table('study_programs')
                ->join('faculties', 'study_programs.faculty_id', '=', 'faculties.id')
                ->select('study_programs.id', 'study_programs.faculty_id', 'study_programs.code', 'study_programs.name')
                ->when($institutionIds !== null, fn ($q) => $q->whereIn('faculties.institution_id', $institutionIds))
                ->orderBy('study_programs.name')->get(),
            'units' => DB::table('units')->select('id', 'institution_id', 'code', 'name')
                ->when($institutionIds !== null, fn ($q) => $q->whereIn('institution_id', $institutionIds))
                ->orderBy('name')->get(),
            'users' => DB::table('users')->where('is_active', true)->select('id', 'name')->orderBy('name')->get(),
            'standards' => $standards,
            'findings' => $findings,
            'rtm_actions' => $rtmActions,
            'self_evaluations' => $evaluations,
        ]);
    }

    public function index(Request $request)
    {
        return $this->scopedProgramsQuery($request->user())
            ->with(['institution:id,name', 'responsible:id,name', 'standard:id,code,title', 'indicator:id,code,statement'])
            ->when($request->filled('institution_id'), fn ($q) => $q->where('institution_id', $request->integer('institution_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($sub) => $sub
                ->where('code', 'like', '%' . $request->string('search')->toString() . '%')
                ->orWhere('title', 'like', '%' . $request->string('search')->toString() . '%')))
            ->orderByDesc('created_at')->paginate(min(max($request->integer('per_page', 20), 1), 100));
    }

    public function report(Request $request)
    {
        $filters = $request->validate([
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'status' => ['nullable', Rule::in(['proposed', 'approved', 'in_progress', 'completed', 'evaluated', 'cancelled'])],
        ]);

        $allPrograms = $this->scopedProgramsQuery($request->user())->get(['start_date', 'created_at']);
        $availableYears = $allPrograms->map(function ($program) {
            $date = $program->start_date ?: $program->created_at;
            return (int) substr((string) $date, 0, 4);
        })->filter()->unique()->sortDesc()->values();

        $programs = $this->scopedProgramsQuery($request->user())
            ->with(['institution:id,name', 'responsible:id,name', 'progressUpdates'])
            ->withCount('evidences')
            ->when($request->filled('institution_id'), fn ($query) => $query->where('institution_id', $request->integer('institution_id')))
            ->when(isset($filters['year']), function ($query) use ($filters) {
                $query->where(function ($dateQuery) use ($filters) {
                    $dateQuery->whereYear('start_date', $filters['year'])
                        ->orWhere(function ($fallbackQuery) use ($filters) {
                            $fallbackQuery->whereNull('start_date')->whereYear('created_at', $filters['year']);
                        });
                });
            })
            ->when(isset($filters['status']), fn ($query) => $query->where('status', $filters['status']))
            ->orderByDesc('created_at')->get();

        $today = now()->toDateString();
        $statusCounts = $programs->countBy('status');
        $rows = $programs->map(function ($program) use ($today) {
            $latestProgress = $program->progressUpdates->first();
            $progressPercent = $latestProgress?->progress_percent;
            if ($progressPercent === null) $progressPercent = in_array($program->status, ['completed', 'evaluated'], true) ? 100 : 0;
            return [
                'id' => $program->id, 'code' => $program->code, 'title' => $program->title,
                'institution' => $program->institution?->name, 'responsible' => $program->responsible?->name,
                'status' => $program->status, 'start_date' => $program->start_date?->toDateString(),
                'program_year' => (int) substr((string) ($program->start_date ?: $program->created_at), 0, 4),
                'due_date' => $program->due_date?->toDateString(),
                'progress_percent' => (int) $progressPercent,
                'latest_progress_date' => $latestProgress?->progress_date?->toDateString(),
                'evidence_count' => (int) $program->evidences_count,
                'target_achieved' => $program->target_achieved,
                'is_overdue' => $program->due_date && $program->due_date->toDateString() < $today
                    && !in_array($program->status, ['completed', 'evaluated', 'cancelled'], true),
            ];
        });
        $activePrograms = $rows->where('status', 'in_progress');
        $summary = [
            'total' => $programs->count(), 'proposed' => (int) ($statusCounts['proposed'] ?? 0),
            'approved' => (int) ($statusCounts['approved'] ?? 0), 'in_progress' => (int) ($statusCounts['in_progress'] ?? 0),
            'completed' => (int) ($statusCounts['completed'] ?? 0), 'evaluated' => (int) ($statusCounts['evaluated'] ?? 0),
            'cancelled' => (int) ($statusCounts['cancelled'] ?? 0), 'overdue' => $rows->where('is_overdue', true)->count(),
            'average_progress' => $activePrograms->isEmpty() ? 0 : (int) round($activePrograms->avg('progress_percent')),
            'target_achieved' => $programs->where('status', 'evaluated')->where('target_achieved', true)->count(),
            'target_not_achieved' => $programs->where('status', 'evaluated')->where('target_achieved', false)->count(),
            'evidence_total' => (int) $programs->sum('evidences_count'),
        ];
        return response()->json(['summary' => $summary, 'programs' => $rows->values(), 'available_years' => $availableYears]);
    }

    public function exportReport(Request $request)
    {
        $data = $this->report($request)->getData(true);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Peningkatan Mutu');

        $sheet->setCellValue('A1', 'LAPORAN PROGRAM PENINGKATAN MUTU - SIMUTU STEBIA');
        $sheet->mergeCells('A1:M1');
        $sheet->setCellValue('A2', 'Dihasilkan: ' . now()->format('d-m-Y H:i'));
        $filterDescription = 'Tahun: ' . ($request->filled('year') ? $request->input('year') : 'Semua')
            . ' | Status: ' . ($request->filled('status') ? $request->input('status') : 'Semua');
        $sheet->setCellValue('A3', $filterDescription);
        $sheet->mergeCells('A3:M3');

        $summary = $data['summary'];
        $sheet->fromArray([[
            'Total Program', 'Diusulkan', 'Disetujui', 'Dalam Pelaksanaan', 'Selesai',
            'Dievaluasi', 'Dibatalkan', 'Terlambat', 'Rata-rata Progres (%)',
            'Target Tercapai', 'Target Belum Tercapai', 'Total Bukti Dukung',
        ]], null, 'A5');
        $sheet->fromArray([[
            $summary['total'], $summary['proposed'], $summary['approved'], $summary['in_progress'],
            $summary['completed'], $summary['evaluated'], $summary['cancelled'], $summary['overdue'],
            $summary['average_progress'], $summary['target_achieved'], $summary['target_not_achieved'],
            $summary['evidence_total'],
        ]], null, 'A6', true);

        $headers = [
            'Kode Program', 'Nama Program', 'Institusi', 'Penanggung Jawab', 'Tahun Program',
            'Status', 'Tanggal Mulai', 'Tenggat', 'Progres (%)', 'Tanggal Progres Terakhir',
            'Jumlah Bukti', 'Capaian Target', 'Terlambat',
        ];
        $sheet->fromArray([$headers], null, 'A8');
        $statusLabels = [
            'proposed' => 'Diusulkan', 'approved' => 'Disetujui',
            'in_progress' => 'Dalam Pelaksanaan', 'completed' => 'Selesai',
            'evaluated' => 'Dievaluasi', 'cancelled' => 'Dibatalkan',
        ];
        $rows = [];
        foreach ($data['programs'] as $program) {
            $rows[] = [
                $program['code'], $program['title'], $program['institution'] ?? '-',
                $program['responsible'] ?? '-', $program['program_year'],
                $statusLabels[$program['status']] ?? $program['status'],
                $program['start_date'] ?? '-', $program['due_date'] ?? '-',
                $program['progress_percent'], $program['latest_progress_date'] ?? '-',
                $program['evidence_count'],
                $program['target_achieved'] === null ? 'Belum dievaluasi' : ($program['target_achieved'] ? 'Tercapai' : 'Belum tercapai'),
                $program['is_overdue'] ? 'Ya' : 'Tidak',
            ];
        }
        if ($rows) {
            $sheet->fromArray($rows, null, 'A9', true);
        }

        // A professional, print-ready institutional report layout.
        $lastRow = max(9, 8 + count($rows));
        $sheet->getDefaultRowDimension()->setRowHeight(20);
        $sheet->getDefaultColumnDimension()->setWidth(14);
        $sheet->getStyle('A1:M' . $lastRow)->getFont()->setName('Aptos')->setSize(10)->getColor()->setARGB('FF243247');

        $sheet->getStyle('A1:M1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF172B4D']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_LEFT],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);
        $sheet->getStyle('A2:M3')->getFont()->setSize(9)->getColor()->setARGB('FF526174');
        $sheet->getStyle('A2:M3')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->mergeCells('A2:M2');
        $sheet->getRowDimension(2)->setRowHeight(21);
        $sheet->getRowDimension(3)->setRowHeight(21);

        $sheet->getStyle('A5:L5')->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF245B68']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getStyle('A6:L6')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['argb' => 'FF17324D']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFEAF2F4']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFD5E1E7']]],
        ]);
        $sheet->getRowDimension(5)->setRowHeight(34);
        $sheet->getRowDimension(6)->setRowHeight(27);
        $sheet->getStyle('A6:L6')->getNumberFormat()->setFormatCode('0');

        $sheet->getStyle('A8:M8')->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF172B4D']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF40536D']]],
        ]);
        $sheet->getRowDimension(8)->setRowHeight(34);
        if ($rows) {
            $sheet->getStyle('A9:M' . $lastRow)->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
            $sheet->getStyle('A9:M' . $lastRow)->getBorders()->getBottom()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setARGB('FFE1E7EF');
            for ($row = 9; $row <= $lastRow; $row++) {
                if (($row - 9) % 2 === 1) {
                    $sheet->getStyle('A' . $row . ':M' . $row)->getFill()
                        ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF4F7FA');
                }
                $sheet->getRowDimension($row)->setRowHeight(32);
            }
        }

        foreach (['A', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M'] as $column) {
            $sheet->getStyle($column . '9:' . $column . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $sheet->getStyle('I9:I' . $lastRow)->getNumberFormat()->setFormatCode('0"%"');
        $sheet->getStyle('K9:K' . $lastRow)->getNumberFormat()->setFormatCode('0');
        $widths = [
            'A' => 19, 'B' => 34, 'C' => 39, 'D' => 24, 'E' => 14, 'F' => 21,
            'G' => 16, 'H' => 16, 'I' => 13, 'J' => 23, 'K' => 14, 'L' => 22, 'M' => 13,
        ];
        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $sheet->freezePane('A9');
        $sheet->setAutoFilter('A8:M' . max(8, $lastRow));
        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)->setFitToHeight(0);
        $sheet->getPageSetup()->setFitToPage(true)->setPrintArea('A1:M' . $lastRow)->setRowsToRepeatAtTopByStartAndEnd(8, 8);
        $sheet->getPageMargins()->setTop(0.45)->setBottom(0.45)->setLeft(0.25)->setRight(0.25);
        $sheet->getHeaderFooter()->setOddHeader('&C&B SIMUTU STEBIA');
        $sheet->getHeaderFooter()->setOddFooter('&L Dokumen laporan internal&C Halaman &P dari &N&R Dicetak: &D');

        $filename = 'laporan-peningkatan-mutu-' . now()->format('Ymd-His') . '.xlsx';
        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function show(Request $request, QualityImprovementProgram $program)
    {
        $this->assertProgramReadAccess($request, $program);
        return response()->json(['data' => $program->load([
            'institution:id,name', 'responsible:id,name', 'standard:id,code,title',
            'indicator:id,code,statement', 'creator:id,name', 'evaluator:id,name', 'progressUpdates', 'evidences',
        ])]);
    }

    public function addProgress(Request $request, QualityImprovementProgram $program)
    {
        $this->assertProgramReadAccess($request, $program);
        abort_unless($program->status === 'in_progress', 422, 'Catatan progres hanya dapat ditambahkan saat program dalam pelaksanaan.');
        $data = $request->validate([
            'progress_date' => ['required', 'date'],
            'progress_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'notes' => ['required', 'string', 'min:5'],
        ]);
        $progress = $program->progressUpdates()->create($data + ['created_by' => $request->user()->id]);

        return response()->json([
            'message' => 'Catatan progres berhasil ditambahkan.',
            'data' => $progress->load('creator:id,name'),
        ], 201);
    }

    public function store(Request $request)
    {
        $data = $this->validateProgramScope($this->validatedData($request));
        $this->validateSource($data);
        $this->validateIndicator($data);

        $program = QualityImprovementProgram::create($data + [
            'status' => 'proposed',
            'created_by' => $request->user()->id,
        ]);

        return response()->json(['data' => $program->fresh()->load(['institution:id,name', 'responsible:id,name'])], 201);
    }

    public function update(Request $request, QualityImprovementProgram $program)
    {
        $this->assertProgramReadAccess($request, $program);
        abort_unless(in_array($program->status, ['proposed', 'approved', 'in_progress'], true), 422, 'Program yang sudah selesai dievaluasi atau dibatalkan tidak dapat diubah.');
        $data = $this->validateProgramScope($this->validatedData($request, true, $program->id) + [
            'institution_id' => $program->institution_id,
            'scope_type' => $program->scope_type ?: 'institution',
            'scope_id' => $program->scope_id,
        ]);
        $this->validateSource($data);
        $this->validateIndicator($data);
        $program->update($data);

        return response()->json(['data' => $program->fresh()->load(['institution:id,name', 'responsible:id,name', 'standard:id,code,title'])]);
    }

    public function changeStatus(Request $request, QualityImprovementProgram $program)
    {
        $this->assertProgramReadAccess($request, $program);
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'in_progress', 'completed', 'cancelled'])],
            'progress_notes' => ['nullable', 'string'],
            'result_description' => ['nullable', 'string'],
            'effectiveness_evaluation' => ['nullable', 'string'],
            'target_achieved' => ['nullable', 'boolean'],
        ]);

        $allowed = [
            'proposed' => ['approved', 'cancelled'],
            'approved' => ['in_progress', 'cancelled'],
            'in_progress' => ['completed', 'cancelled'],
            'completed' => [],
            'evaluated' => [],
            'cancelled' => [],
        ];
        abort_unless(in_array($data['status'], $allowed[$program->status] ?? [], true), 422, 'Perubahan status tidak sesuai urutan proses.');

        if ($data['status'] === 'completed') {
            $request->validate([
                'result_description' => ['required', 'string'],
                'progress_notes' => ['nullable', 'string'],
            ]);
        }

        $program->update($data);

        return response()->json(['data' => $program->fresh()]);
    }

    public function evaluate(Request $request, QualityImprovementProgram $program)
    {
        $this->assertProgramReadAccess($request, $program);
        abort_if((int) $program->created_by === (int) $request->user()->id, 403, 'Reviewer tidak boleh mengevaluasi program yang dibuat sendiri.');
        abort_unless($program->status === 'completed', 422, 'Program harus berstatus selesai sebelum dievaluasi.');
        $data = $request->validate([
            'effectiveness_evaluation' => ['required', 'string'],
            'target_achieved' => ['required', 'boolean'],
        ]);
        $program->update($data + [
            'status' => 'evaluated',
            'evaluated_by' => $request->user()->id,
            'evaluated_at' => now(),
        ]);

        return response()->json(['data' => $program->fresh()->load('evaluator:id,name')]);
    }


    public function uploadEvidence(Request $request, QualityImprovementProgram $program)
    {
        $this->assertProgramReadAccess($request, $program);
        abort_unless(in_array($program->status, ['proposed', 'approved', 'in_progress', 'completed'], true), 422, 'Bukti hanya dapat ditambahkan sebelum program dievaluasi atau dibatalkan.');

        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $file = $data['file'];
        $filename = $this->safeEvidenceFilename($file->getClientOriginalName());

        if (config('google_drive.enabled')) {
            $folderId = config('google_drive.quality_improvement_folder_id');
            abort_unless($folderId, 500, 'Folder Google Drive bukti Peningkatan Mutu belum dikonfigurasi.');
            $uploaded = app(GoogleDriveStorage::class)->upload($file, $folderId, $filename);
            $path = $uploaded['id'];
            $disk = 'google';
            $mimeType = $uploaded['mime_type'] ?: $file->getMimeType();
            $fileSize = $uploaded['size'] ?: $file->getSize();
        } else {
            $path = $file->store("quality-improvements/{$program->id}", 'local');
            $disk = 'local';
            $mimeType = $file->getMimeType();
            $fileSize = $file->getSize();
        }

        $evidence = $program->evidences()->create([
            'file_path' => $path,
            'storage_disk' => $disk,
            'original_name' => $filename,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'description' => $data['description'] ?? null,
            'uploaded_by' => $request->user()->id,
        ]);

        return response()->json(['data' => $evidence->load('uploader:id,name')->makeHidden('file_path')], 201);
    }

    public function downloadEvidence(Request $request, QualityImprovementProgram $program, QualityImprovementEvidence $evidence)
    {
        $this->assertProgramReadAccess($request, $program);
        abort_unless($evidence->program_id === $program->id, 404);
        $filename = $this->safeEvidenceFilename($evidence->original_name);
        $disk = $evidence->storage_disk ?: 'local';
        $mimeType = $evidence->mime_type ?: 'application/octet-stream';
        $inline = $request->boolean('inline');

        if ($inline) {
            abort_unless(in_array(strtolower($mimeType), ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp'], true), 415, 'Jenis dokumen ini tidak dapat ditampilkan langsung. Silakan unduh.');
        }

        if ($disk === 'google') {
            $contents = app(GoogleDriveStorage::class)->download($evidence->file_path)['stream'];
        } else {
            abort_unless(Storage::disk($disk)->exists($evidence->file_path), 404);
            $contents = Storage::disk($disk)->get($evidence->file_path);
        }

        $disposition = $inline ? 'inline' : 'attachment';
        $fallbackFilename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'download';
        return response($contents, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => $disposition . '; filename="' . $fallbackFilename . '"; ' . "filename*=UTF-8''" . rawurlencode($filename),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroyEvidence(Request $request, QualityImprovementProgram $program, QualityImprovementEvidence $evidence)
    {
        $this->assertProgramReadAccess($request, $program);
        abort_unless($evidence->program_id === $program->id, 404);
        abort_unless(in_array($program->status, ['proposed', 'approved', 'in_progress', 'completed'], true), 422, 'Bukti tidak dapat dihapus setelah program dievaluasi atau dibatalkan.');

        $evidence->delete();
        if ($evidence->storage_disk === 'google') {
            app(GoogleDriveStorage::class)->trash($evidence->file_path);
        } else {
            Storage::disk($evidence->storage_disk ?: 'local')->delete($evidence->file_path);
        }

        return response()->json(['message' => 'Bukti pendukung berhasil dihapus.']);
    }

    private function safeEvidenceFilename(?string $filename): string
    {
        $filename = str_replace(chr(92), '/', (string) $filename);
        $filename = basename($filename);
        $filename = preg_replace('/[\x00-\x1F\x7F]/', '', $filename) ?? '';
        $filename = preg_replace('/[<>:"|?*]/', '_', $filename) ?? '';
        $filename = trim($filename, " .\t\n\r\0\x0B");
        $filename = mb_substr($filename, 0, 180);
        return $filename !== '' ? $filename : 'bukti-dokumen';
    }

    private function validatedData(Request $request, bool $partial = false, ?int $ignoreId = null): array
    {
        $required = $partial ? 'sometimes' : 'required';
        return $request->validate([
            'institution_id' => [$required, 'integer', 'exists:institutions,id'],
            'scope_type' => ['sometimes', Rule::in(['institution', 'faculty', 'study_program', 'unit'])],
            'scope_id' => ['nullable', 'integer', 'min:1'],
            'code' => [$required, 'string', 'max:50', Rule::unique('quality_improvement_programs')->where('institution_id', $request->input('institution_id'))->ignore($ignoreId)],
            'title' => [$required, 'string', 'max:200'],
            'problem_statement' => [$required, 'string'],
            'improvement_plan' => [$required, 'string'],
            'source_type' => [$required, Rule::in(['self_evaluation', 'ami_finding', 'rtm_action', 'institutional_initiative'])],
            'source_id' => ['nullable', 'integer', 'min:1'],
            'source_label' => ['nullable', 'string', 'max:200'],
            'standard_id' => ['nullable', 'integer', 'exists:standards,id'],
            'standard_indicator_id' => ['nullable', 'integer', 'exists:standard_indicators,id'],
            'baseline' => ['nullable', 'string'],
            'target' => ['nullable', 'string'],
            'success_indicator' => ['nullable', 'string'],
            'responsible_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);
    }

    private function validateSource(array $data): void
    {
        if (empty($data['source_id'])) {
            abort_if(($data['source_type'] ?? null) !== 'institutional_initiative', 422, 'Sumber evaluasi, AMI, atau RTM wajib dipilih.');
            return;
        }

        $source = match ($data['source_type']) {
            'ami_finding' => AmiFinding::with('assignment.cycle')->find($data['source_id']),
            'rtm_action' => RtmAction::with('meeting')->find($data['source_id']),
            'self_evaluation' => SelfEvaluation::find($data['source_id']),
            default => null,
        };
        abort_if(!$source, 422, 'Sumber peningkatan mutu tidak ditemukan.');
        $sourceInstitutionId = match ($data['source_type']) {
            'ami_finding' => $source->assignment?->cycle?->institution_id,
            'rtm_action' => $source->meeting?->institution_id,
            'self_evaluation' => $source->institution_id,
            default => null,
        };
        abort_unless((int) $sourceInstitutionId === (int) ($data['institution_id'] ?? $sourceInstitutionId), 422, 'Sumber peningkatan harus berasal dari institusi yang sama.');
    }

    private function validateIndicator(array $data): void
    {
        if (empty($data['standard_indicator_id'])) return;
        $indicator = StandardIndicator::with('standard')->findOrFail($data['standard_indicator_id']);
        abort_unless(empty($data['standard_id']) || (int) $indicator->standard_id === (int) $data['standard_id'], 422, 'Indikator harus berasal dari standar yang dipilih.');
        if (!empty($data['institution_id'])) {
            abort_unless((int) $indicator->standard?->institution_id === (int) $data['institution_id'], 422, 'Standar indikator harus berasal dari institusi yang dipilih.');
        }
    }
}
