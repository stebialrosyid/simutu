<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Standard;
use App\Models\StandardIndicator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StandardController extends Controller
{
    public function index(Request $request)
    {
        $query = Standard::query()
            ->with(['institution:id,name', 'indicators'])
            ->withCount('indicators')
            ->orderBy('code');

        if ($request->filled('institution_id')) {
            $query->where('institution_id', $request->integer('institution_id'));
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

        return $query->paginate(min($request->integer('per_page', 20), 100));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'institution_id' => ['required', 'exists:institutions,id'],
            'code' => ['required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:200'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'effective_date' => ['nullable', 'date'],
        ]);

        $data['created_by'] = $request->user()->id;
        $standard = Standard::create($data);

        return response()->json($standard->load('institution:id,name'), 201);
    }

    public function show(Standard $standard)
    {
        return $standard->load(['institution:id,name', 'indicators', 'creator:id,name']);
    }

    public function update(Request $request, Standard $standard)
    {
        $data = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('standards')->where('institution_id', $standard->institution_id)->ignore($standard->id)],
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'category' => ['sometimes', 'nullable', 'string', 'max:100'],
            'description' => ['sometimes', 'nullable', 'string'],
            'effective_date' => ['sometimes', 'nullable', 'date'],
            'status' => ['sometimes', Rule::in(['draft', 'active', 'archived'])],
        ]);

        $standard->update($data);

        return $standard->fresh()->load(['institution:id,name', 'indicators']);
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
}
