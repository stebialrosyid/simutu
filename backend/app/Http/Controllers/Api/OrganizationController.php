<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Institution;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            'code' => ['required', 'string', 'max:30', Rule::unique('faculties')->where('institution_id', $request->input('institution_id'))],
            'name' => ['required', 'string', 'max:150'],
        ]);

        return response()->json(Faculty::create($data), 201);
    }

    public function updateFaculty(Request $request, Faculty $faculty)
    {
        $data = $request->validate([
            'institution_id' => ['required', 'exists:institutions,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('faculties')->where('institution_id', $request->input('institution_id'))->ignore($faculty->id)],
            'name' => ['required', 'string', 'max:150'],
        ]);

        $faculty->update($data);
        return response()->json($faculty->load('institution:id,name'));
    }

    public function destroyFaculty(Faculty $faculty)
    {
        if ($faculty->studyPrograms()->exists()) {
            return response()->json(['message' => 'Fakultas tidak dapat dihapus karena masih memiliki program studi. Pindahkan program studi terlebih dahulu.'], 422);
        }

        if (DB::table('ami_assignments')->where('faculty_id', $faculty->id)->exists()
            || DB::table('user_ami_scopes')->where('auditee_type', 'faculty')->where('auditee_id', $faculty->id)->exists()) {
            return response()->json(['message' => 'Fakultas tidak dapat dihapus karena masih digunakan dalam penugasan AMI atau cakupan akses akun Auditee.'], 422);
        }

        $faculty->delete();
        return response()->json(['message' => 'Fakultas berhasil dihapus.']);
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

    public function updateStudyProgram(Request $request, StudyProgram $studyProgram)
    {
        $data = $request->validate([
            'faculty_id' => ['required', 'exists:faculties,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('study_programs')->where('faculty_id', $request->input('faculty_id'))->ignore($studyProgram->id)],
            'pddikti_code' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]+$/', Rule::unique('study_programs', 'pddikti_code')->ignore($studyProgram->id)],
            'name' => ['required', 'string', 'max:150'],
            'degree_level' => ['nullable', 'string', 'max:20'],
            'accreditation_status' => ['nullable', 'string', 'max:50'],
        ]);

        $studyProgram->update($data);
        return response()->json($studyProgram->load('faculty:id,name'));
    }

    public function destroyStudyProgram(StudyProgram $studyProgram)
    {
        if (DB::table('ami_assignments')->where('study_program_id', $studyProgram->id)->exists()
            || DB::table('user_ami_scopes')->where('auditee_type', 'study_program')->where('auditee_id', $studyProgram->id)->exists()) {
            return response()->json(['message' => 'Program studi tidak dapat dihapus karena masih digunakan dalam penugasan AMI atau cakupan akses akun Auditee.'], 422);
        }

        $studyProgram->delete();
        return response()->json(['message' => 'Program studi berhasil dihapus.']);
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

    public function updateUnit(Request $request, Unit $unit)
    {
        $data = $request->validate([
            'institution_id' => ['required', 'exists:institutions,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('units')->where('institution_id', $request->input('institution_id'))->ignore($unit->id)],
            'name' => ['required', 'string', 'max:150'],
            'unit_type' => ['nullable', 'string', 'max:50'],
        ]);

        $unit->update($data);
        return response()->json($unit->load('institution:id,name'));
    }

    public function destroyUnit(Unit $unit)
    {
        if (DB::table('self_evaluation_results')->where('unit_id', $unit->id)->exists()
            || DB::table('ami_assignments')->where('unit_id', $unit->id)->exists()
            || DB::table('user_ami_scopes')->where('auditee_type', 'unit')->where('auditee_id', $unit->id)->exists()) {
            return response()->json(['message' => 'Unit kerja tidak dapat dihapus karena masih digunakan dalam Evaluasi Diri, penugasan AMI, atau cakupan akses akun Auditee.'], 422);
        }

        $unit->delete();
        return response()->json(['message' => 'Unit kerja berhasil dihapus.']);
    }
}
