<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RtmMeeting;
use App\Models\RtmAction;
use App\Models\AmiFinding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RtmController extends Controller
{
    public function index(Request $request)
    {
        $meetings = RtmMeeting::with(['institution:id,name', 'creator:id,name'])
            ->withCount(['participants', 'actions'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('meeting_date')->orderByDesc('id')
            ->paginate(min($request->integer('per_page', 20), 100));

        return response()->json($meetings);
    }

    public function options()
    {
        return response()->json([
            'institutions' => DB::table('institutions')->select('id', 'name')->orderBy('name')->get(),
            'users' => DB::table('users')->where('is_active', true)->select('id', 'name', 'email')->orderBy('name')->get(),
            'findings' => AmiFinding::with(['assignment.cycle:id,institution_id,code,title', 'assignment.studyProgram:id,name', 'assignment.faculty:id,name', 'assignment.unit:id,name'])
                ->whereIn('status', ['open', 'in_progress', 'submitted', 'rejected'])
                ->latest()->get()->map(fn ($finding) => [
                    'id' => $finding->id,
                    'finding_code' => $finding->finding_code,
                    'title' => $finding->title,
                    'status' => $finding->status,
                    'institution_id' => $finding->assignment?->cycle?->institution_id,
                    'scope' => $finding->assignment?->studyProgram?->name ?? $finding->assignment?->faculty?->name ?? $finding->assignment?->unit?->name ?? 'Institusi',
                    'cycle_code' => $finding->assignment?->cycle?->code,
                ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'institution_id' => ['required', 'exists:institutions,id'],
            'code' => ['required', 'string', 'max:40', Rule::unique('rtm_meetings')->where('institution_id', $request->input('institution_id'))],
            'title' => ['required', 'string', 'max:200'],
            'academic_year' => ['nullable', 'string', 'max:20'],
            'meeting_date' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:200'],
            'agenda' => ['nullable', 'string'],
            'minutes' => ['nullable', 'string'],
            'conclusion' => ['nullable', 'string'],
            'participants' => ['sometimes', 'array'],
            'participants.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
            'participants.*.name' => ['required', 'string', 'max:160'],
            'participants.*.position' => ['nullable', 'string', 'max:160'],
        ]);

        $meeting = DB::transaction(function () use ($data, $request) {
            $participants = $data['participants'] ?? [];
            unset($data['participants']);
            $meeting = RtmMeeting::create($data + ['created_by' => $request->user()->id, 'status' => 'draft']);
            foreach ($participants as $participant) $meeting->participants()->create($participant);
            return $meeting;
        });

        return response()->json(['data' => $meeting->load(['institution', 'participants.user', 'creator'])], 201);
    }

    public function show(RtmMeeting $rtmMeeting)
    {
        return response()->json(['data' => $rtmMeeting->load([
            'institution:id,name', 'creator:id,name', 'approver:id,name',
            'participants.user:id,name,email',
            'actions.responsible:id,name,email', 'actions.verifier:id,name',
            'actions.amiFinding:id,finding_code,title,status',
            'actions.amiFinding.assignment.cycle:id,code,title',
        ])]);
    }

    public function update(Request $request, RtmMeeting $rtmMeeting)
    {
        abort_unless(in_array($rtmMeeting->status, ['draft', 'scheduled'], true), 422, 'Rapat yang sudah dilaksanakan tidak dapat diubah pada bagian identitas dan agenda.');
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'academic_year' => ['nullable', 'string', 'max:20'],
            'meeting_date' => ['sometimes', 'required', 'date'],
            'location' => ['nullable', 'string', 'max:200'],
            'agenda' => ['nullable', 'string'],
            'minutes' => ['nullable', 'string'],
            'conclusion' => ['nullable', 'string'],
            'participants' => ['sometimes', 'array'],
            'participants.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
            'participants.*.name' => ['required', 'string', 'max:160'],
            'participants.*.position' => ['nullable', 'string', 'max:160'],
            'participants.*.attendance' => ['nullable', Rule::in(['invited', 'present', 'absent'])],
        ]);

        DB::transaction(function () use ($data, $rtmMeeting) {
            $participants = $data['participants'] ?? null;
            unset($data['participants']);
            $rtmMeeting->update($data);
            if ($participants !== null) {
                $rtmMeeting->participants()->delete();
                foreach ($participants as $participant) $rtmMeeting->participants()->create($participant);
            }
        });

        return response()->json(['data' => $rtmMeeting->fresh()->load(['participants.user'])]);
    }

    public function changeStatus(Request $request, RtmMeeting $rtmMeeting)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['scheduled', 'held', 'closed'])]]);
        $next = $data['status'];
        $allowed = [
            'draft' => ['scheduled'],
            'scheduled' => ['held'],
            'approved' => ['closed'],
        ];
        abort_unless(in_array($next, $allowed[$rtmMeeting->status] ?? [], true), 422, 'Perubahan status rapat tidak sesuai urutan proses.');

        if ($next === 'held') {
            $request->validate(['minutes' => ['required', 'string'], 'conclusion' => ['required', 'string']]);
            $rtmMeeting->update(['status' => $next, 'minutes' => $request->input('minutes'), 'conclusion' => $request->input('conclusion')]);
        } else {
            $rtmMeeting->update(['status' => $next]);
        }

        return response()->json(['data' => $rtmMeeting->fresh()]);
    }

    public function approveMeeting(Request $request, RtmMeeting $rtmMeeting)
    {
        abort_unless($rtmMeeting->status === 'held', 422, 'Hanya rapat yang telah dilaksanakan yang dapat disahkan.');
        $rtmMeeting->update(['status' => 'approved', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
        return response()->json(['data' => $rtmMeeting->fresh()]);
    }

    public function storeAction(Request $request, RtmMeeting $rtmMeeting)
    {
        abort_unless(in_array($rtmMeeting->status, ['draft', 'scheduled', 'held'], true), 422, 'Keputusan tidak dapat ditambahkan setelah rapat disahkan.');
        $data = $request->validate([
            'ami_finding_id' => ['nullable', 'integer', 'exists:ami_findings,id'],
            'title' => ['required', 'string', 'max:200'],
            'decision' => ['required', 'string'],
            'description' => ['nullable', 'string'],
            'responsible_user_id' => ['nullable', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
        ]);

        if (!empty($data['ami_finding_id'])) {
            $finding = AmiFinding::with('assignment.cycle')->findOrFail($data['ami_finding_id']);
            abort_unless((int) $finding->assignment->cycle->institution_id === (int) $rtmMeeting->institution_id, 422, 'Temuan AMI harus berasal dari institusi yang sama dengan rapat RTM.');
        }

        $action = $rtmMeeting->actions()->create($data + ['created_by' => $request->user()->id]);
        return response()->json(['data' => $action->fresh()->load(['responsible:id,name', 'amiFinding:id,finding_code,title'])], 201);
    }

    public function updateAction(Request $request, RtmMeeting $rtmMeeting, RtmAction $rtmAction)
    {
        abort_unless((int) $rtmAction->rtm_meeting_id === (int) $rtmMeeting->id, 404);
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'decision' => ['sometimes', 'required', 'string'],
            'description' => ['nullable', 'string'],
            'responsible_user_id' => ['nullable', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
            'status' => ['sometimes', Rule::in(['planned', 'in_progress', 'completed', 'cancelled'])],
            'progress_notes' => ['nullable', 'string'],
        ]);
        if (($data['status'] ?? null) === 'completed') $data['completed_at'] = now();
        $rtmAction->update($data);
        return response()->json(['data' => $rtmAction->fresh()->load('responsible:id,name')]);
    }

    public function verifyAction(Request $request, RtmMeeting $rtmMeeting, RtmAction $rtmAction)
    {
        abort_unless((int) $rtmAction->rtm_meeting_id === (int) $rtmMeeting->id, 404);
        abort_unless($rtmAction->status === 'completed', 422, 'Hanya tindak lanjut yang sudah selesai yang dapat diverifikasi.');
        $rtmAction->update(['status' => 'verified', 'verified_by' => $request->user()->id, 'verified_at' => now()]);
        return response()->json(['data' => $rtmAction->fresh()]);
    }
}
