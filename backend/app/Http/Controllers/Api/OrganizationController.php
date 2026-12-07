<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Institution;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrganizationController extends Controller
{
    public function institutions()
    {
        return Institution::query()->orderBy('name')->get();
    }

    public function faculties()
    {
        return Faculty::with('institution:id,name')->orderBy('name')->paginate(20);
    }

    public function studyPrograms()
    {
        return StudyProgram::with('faculty:id,name')->orderBy('name')->paginate(100);
    }

    public function units()
    {
        return Unit::with('institution:id,name')->orderBy('name')->paginate(20);
    }

    public function storeFaculty(Request $request)
    {
        $data = $request->validate([
            'institution_id' => ['required', 'exists:institutions,id'],
            'code' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:150'],
        ]);

        return response()->json(Faculty::create($data), 201);
    }

    public function storeStudyProgram(Request $request)
    {
        $data = $request->validate([
            'faculty_id' => ['required', 'exists:faculties,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('study_programs')->where('faculty_id', $request->input('faculty_id'))],
            'pddikti_code' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]+$/', 'unique:study_programs,pddikti_code'],
            'name' => ['required', 'string', 'max:150'],
            'degree_level' => ['nullable', 'string', 'max:20'],
            'accreditation_status' => ['nullable', 'string', 'max:50'],
        ]);

        return response()->json(StudyProgram::create($data), 201);
    }

    public function storeUnit(Request $request)
    {
        $data = $request->validate([
            'institution_id' => ['required', 'exists:institutions,id'],
            'code' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:150'],
            'unit_type' => ['nullable', 'string', 'max:50'],
        ]);

        return response()->json(Unit::create($data), 201);
    }
}
