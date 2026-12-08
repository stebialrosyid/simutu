<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SelfEvaluation;
use App\Models\SelfEvaluationEvidence;
use App\Models\SelfEvaluationResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SelfEvaluationController extends Controller
{
    public function index(Request $request)
    {
        $query = SelfEvaluation::query()
            ->with(['institution:id,name', 'academicYear:id,name', 'creator:id,name'])
            ->withCount('results')
            ->latest();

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
            'title' => ['required', 'string', 'max:200'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);

        $data['created_by'] = $request->user()->id;
        $data['status'] = 'draft';
        $evaluation = SelfEvaluation::create($data);

        return response()->json($evaluation->load(['institution:id,name', 'creator:id,name']), 201);
    }

    public function show(SelfEvaluation $selfEvaluation)
    {
        return $selfEvaluation->load([
            'institution:id,name',
            'academicYear:id,name',
            'creator:id,name',
            'reviewer:id,name',
            'results.indicator.standard:id,code,title',
            'results.unit:id,code,name',
            'results.evidences:id,self_evaluation_result_id,original_name,mime_type,file_size,description,created_at',
        ]);
    }

    public function update(Request $request, SelfEvaluation $selfEvaluation)
    {
        abort_unless(in_array($selfEvaluation->status, ['draft', 'in_progress', 'returned'], true), 422, 'Evaluasi hanya dapat diubah ketika masih berupa draft, berjalan, atau dikembalikan.');

        $data = $request->validate([
            'institution_id' => ['sometimes', 'required', 'exists:institutions,id'],
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'period_start' => ['sometimes', 'required', 'date'],
            'period_end' => ['sometimes', 'required', 'date'],
            'status' => ['sometimes', Rule::in(['draft', 'in_progress'])],
        ]);

        $start = $data['period_start'] ?? $selfEvaluation->period_start->toDateString();
        $end = $data['period_end'] ?? $selfEvaluation->period_end->toDateString();
        validator(['start' => $start, 'end' => $end], ['end' => ['after_or_equal:start']])->validate();

        $selfEvaluation->update($data);

        return $selfEvaluation->fresh()->load('institution:id,name');
    }

    public function destroy(SelfEvaluation $selfEvaluation)
    {
        abort_unless($selfEvaluation->status === 'draft', 422, 'Hanya evaluasi berstatus Draft yang dapat dihapus.');

        $filePaths = $selfEvaluation->results()
            ->with('evidences:id,self_evaluation_result_id,file_path')
            ->get()
            ->flatMap(fn ($result) => $result->evidences->pluck('file_path'))
            ->all();

        DB::transaction(fn () => $selfEvaluation->delete());

        if ($filePaths) {
            Storage::disk('local')->delete($filePaths);
        }

        return response()->json(['message' => 'Evaluasi diri berhasil dihapus.']);
    }

    public function saveResult(Request $request, SelfEvaluation $selfEvaluation)
    {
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

    public function destroyResult(SelfEvaluation $selfEvaluation, SelfEvaluationResult $result)
    {
        abort_unless($result->self_evaluation_id === $selfEvaluation->id, 404);
        abort_unless(in_array($selfEvaluation->status, ['draft', 'in_progress', 'returned'], true), 422, 'Penilaian tidak dapat dihapus pada status evaluasi saat ini.');

        $filePaths = $result->evidences()->pluck('file_path')->all();

        DB::transaction(fn () => $result->delete());

        if ($filePaths) {
            Storage::disk('local')->delete($filePaths);
        }

        return response()->json(['message' => 'Penilaian indikator berhasil dihapus.']);
    }

    public function uploadEvidence(Request $request, SelfEvaluation $selfEvaluation, SelfEvaluationResult $result)
    {
        abort_unless($result->self_evaluation_id === $selfEvaluation->id, 404);
        abort_unless(in_array($selfEvaluation->status, ['draft', 'in_progress', 'returned'], true), 422, 'Bukti tidak dapat ditambahkan pada status saat ini.');

        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $file = $data['file'];
        $path = $file->store("self-evaluations/{$selfEvaluation->id}", 'local');

        $evidence = $result->evidences()->create([
            'file_path' => $path,
            'original_name' => $this->safeEvidenceFilename($file->getClientOriginalName()),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'description' => $data['description'] ?? null,
            'uploaded_by' => $request->user()->id,
        ]);

        return response()->json($evidence->makeHidden('file_path'), 201);
    }

    public function downloadEvidence(SelfEvaluation $selfEvaluation, SelfEvaluationEvidence $evidence)
    {
        abort_unless($evidence->result()->where('self_evaluation_id', $selfEvaluation->id)->exists(), 404);
        abort_unless(Storage::disk('local')->exists($evidence->file_path), 404);

        return Storage::disk('local')->download($evidence->file_path, $this->safeEvidenceFilename($evidence->original_name));
    }

    public function submit(Request $request, SelfEvaluation $selfEvaluation)
    {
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
