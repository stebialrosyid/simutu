<?php

namespace Tests\Feature;

use App\Models\Faculty;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\QualityImprovementProgram;
use App\Models\QualityImprovementEvidence;
use App\Models\Role;
use App\Models\StudyProgram;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use Tests\TestCase;

class QualityImprovementScopeSecurityTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private Unit $unitA;
    private Unit $unitB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->institution = Institution::create(['name' => 'Institusi Uji QI', 'institution_code' => 'QI-SEC']);
        $this->unitA = Unit::create(['institution_id' => $this->institution->id, 'code' => 'QI-A', 'name' => 'Unit A']);
        $this->unitB = Unit::create(['institution_id' => $this->institution->id, 'code' => 'QI-B', 'name' => 'Unit B']);
    }

    private function userWithPermissions(array $permissions, string $roleName): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $role = Role::firstOrCreate(['name' => $roleName]);
        foreach ($permissions as $name) {
            $permission = Permission::firstOrCreate(['name' => $name]);
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }
        $user->roles()->syncWithoutDetaching([$role->id]);
        return $user;
    }

    private function assignScope(User $user, string $type, int $id): void
    {
        DB::table('user_ami_scopes')->insert([
            'user_id' => $user->id, 'auditee_type' => $type, 'auditee_id' => $id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function program(User $creator, string $code, string $scopeType, ?int $scopeId): QualityImprovementProgram
    {
        return QualityImprovementProgram::create([
            'institution_id' => $this->institution->id,
            'scope_type' => $scopeType, 'scope_id' => $scopeId,
            'code' => $code, 'title' => $code,
            'problem_statement' => 'Masalah uji keamanan.',
            'improvement_plan' => 'Rencana uji keamanan.',
            'source_type' => 'institutional_initiative',
            'status' => 'proposed', 'created_by' => $creator->id,
        ]);
    }

    public function test_auditee_can_only_list_open_and_report_programs_in_assigned_unit_scope(): void
    {
        $auditee = $this->userWithPermissions(['quality-improvement.view'], 'Auditee');
        $this->assignScope($auditee, 'unit', $this->unitA->id);
        $this->program($auditee, 'QI-UNIT-A', 'unit', $this->unitA->id);
        $this->program($auditee, 'QI-UNIT-B', 'unit', $this->unitB->id);

        $this->actingAs($auditee)->getJson('/api/v1/quality-improvements')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonFragment(['code' => 'QI-UNIT-A'])
            ->assertJsonMissing(['code' => 'QI-UNIT-B']);

        $this->getJson('/api/v1/quality-improvements/report')
            ->assertOk()->assertJsonPath('summary.total', 1)
            ->assertJsonPath('programs.0.code', 'QI-UNIT-A');
    }

    public function test_auditee_cannot_open_program_or_download_data_outside_assigned_scope(): void
    {
        $auditee = $this->userWithPermissions(['quality-improvement.view'], 'Auditee');
        $this->assignScope($auditee, 'unit', $this->unitA->id);
        $outside = $this->program($auditee, 'QI-OUTSIDE', 'unit', $this->unitB->id);

        $this->actingAs($auditee)->getJson('/api/v1/quality-improvements/' . $outside->id)
            ->assertForbidden();
    }

    public function test_institution_scope_can_read_legacy_institution_level_programs(): void
    {
        $auditee = $this->userWithPermissions(['quality-improvement.view'], 'Auditee');
        $this->assignScope($auditee, 'institution', $this->institution->id);
        $legacy = $this->program($auditee, 'QI-LEGACY', 'institution', null);

        $this->actingAs($auditee)->getJson('/api/v1/quality-improvements/' . $legacy->id)
            ->assertOk()->assertJsonPath('data.code', 'QI-LEGACY');
    }

    public function test_reviewer_can_read_program_but_cannot_change_status_or_manage_evidence(): void
    {
        $creator = $this->userWithPermissions(['quality-improvement.view', 'quality-improvement.manage'], 'Admin SPMI');
        $program = $this->program($creator, 'QI-REVIEW', 'institution', null);
        $reviewer = $this->userWithPermissions(['quality-improvement.view', 'quality-improvement.review'], 'Reviewer');

        $this->actingAs($reviewer)->getJson('/api/v1/quality-improvements/' . $program->id)->assertOk();
        $this->patchJson('/api/v1/quality-improvements/' . $program->id . '/status', ['status' => 'approved'])->assertForbidden();
        $this->postJson('/api/v1/quality-improvements/' . $program->id . '/evidences', [])->assertForbidden();
        $evidence = QualityImprovementEvidence::create([
            'program_id' => $program->id, 'file_path' => 'private/test.pdf', 'storage_disk' => 'local',
            'original_name' => 'test.pdf', 'mime_type' => 'application/pdf', 'file_size' => 12,
            'uploaded_by' => $creator->id,
        ]);
        $this->deleteJson('/api/v1/quality-improvements/' . $program->id . '/evidences/' . $evidence->id)->assertForbidden();
    }

    public function test_reviewer_cannot_evaluate_a_program_they_created(): void
    {
        $reviewer = $this->userWithPermissions(['quality-improvement.view', 'quality-improvement.review'], 'Reviewer');
        $program = $this->program($reviewer, 'QI-SELF-REVIEW', 'institution', null);
        $program->update(['status' => 'completed', 'result_description' => 'Hasil uji.']);

        $this->actingAs($reviewer)->postJson('/api/v1/quality-improvements/' . $program->id . '/evaluate', [
            'effectiveness_evaluation' => 'Evaluasi sendiri.',
            'target_achieved' => true,
        ])->assertForbidden();
    }

    public function test_manager_cannot_assign_scope_from_another_institution(): void
    {
        $otherInstitution = Institution::create(['name' => 'Institusi Lain', 'institution_code' => 'QI-OTHER']);
        $otherUnit = Unit::create(['institution_id' => $otherInstitution->id, 'code' => 'OTHER', 'name' => 'Unit Lain']);
        $manager = $this->userWithPermissions(['quality-improvement.view', 'quality-improvement.manage'], 'Admin SPMI');

        $this->actingAs($manager)->postJson('/api/v1/quality-improvements', [
            'institution_id' => $this->institution->id,
            'scope_type' => 'unit', 'scope_id' => $otherUnit->id,
            'code' => 'QI-CROSS-INSTITUTION', 'title' => 'Uji lintas institusi',
            'problem_statement' => 'Masalah.', 'improvement_plan' => 'Rencana.',
            'source_type' => 'institutional_initiative',
        ])->assertUnprocessable();
    }

    public function test_faculty_scope_includes_its_study_programs_but_excludes_other_faculties(): void
    {
        $facultyA = Faculty::create(['institution_id' => $this->institution->id, 'code' => 'FA', 'name' => 'Fakultas A']);
        $facultyB = Faculty::create(['institution_id' => $this->institution->id, 'code' => 'FB', 'name' => 'Fakultas B']);
        $programA = StudyProgram::create(['faculty_id' => $facultyA->id, 'code' => 'PA', 'name' => 'Program A']);
        $programB = StudyProgram::create(['faculty_id' => $facultyB->id, 'code' => 'PB', 'name' => 'Program B']);
        $auditee = $this->userWithPermissions(['quality-improvement.view'], 'Auditee');
        $this->assignScope($auditee, 'faculty', $facultyA->id);

        $this->program($auditee, 'QI-FACULTY', 'faculty', $facultyA->id);
        $this->program($auditee, 'QI-PROGRAM-A', 'study_program', $programA->id);
        $this->program($auditee, 'QI-PROGRAM-B', 'study_program', $programB->id);
        $this->program($auditee, 'QI-UNIT-OTHER', 'unit', $this->unitA->id);

        $this->actingAs($auditee)->getJson('/api/v1/quality-improvements')
            ->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonFragment(['code' => 'QI-FACULTY'])
            ->assertJsonFragment(['code' => 'QI-PROGRAM-A'])
            ->assertJsonMissing(['code' => 'QI-PROGRAM-B'])
            ->assertJsonMissing(['code' => 'QI-UNIT-OTHER']);
    }

    public function test_study_program_scope_cannot_read_another_program_in_same_institution(): void
    {
        $faculty = Faculty::create(['institution_id' => $this->institution->id, 'code' => 'FS', 'name' => 'Fakultas Studi']);
        $programA = StudyProgram::create(['faculty_id' => $faculty->id, 'code' => 'SA', 'name' => 'Studi A']);
        $programB = StudyProgram::create(['faculty_id' => $faculty->id, 'code' => 'SB', 'name' => 'Studi B']);
        $auditee = $this->userWithPermissions(['quality-improvement.view'], 'Auditee');
        $this->assignScope($auditee, 'study_program', $programA->id);
        $inside = $this->program($auditee, 'QI-STUDY-A', 'study_program', $programA->id);
        $outside = $this->program($auditee, 'QI-STUDY-B', 'study_program', $programB->id);

        $this->actingAs($auditee)->getJson('/api/v1/quality-improvements')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonFragment(['code' => 'QI-STUDY-A'])
            ->assertJsonMissing(['code' => 'QI-STUDY-B']);
        $this->getJson('/api/v1/quality-improvements/' . $outside->id)->assertForbidden();
        $this->getJson('/api/v1/quality-improvements/' . $inside->id)->assertOk();
    }

    public function test_auditee_without_manage_permission_cannot_create_or_update_programs(): void
    {
        $auditee = $this->userWithPermissions(['quality-improvement.view'], 'Auditee');
        $this->assignScope($auditee, 'unit', $this->unitA->id);
        $program = $this->program($auditee, 'QI-NO-MANAGE', 'unit', $this->unitA->id);

        $this->actingAs($auditee)->postJson('/api/v1/quality-improvements', [
            'institution_id' => $this->institution->id,
            'scope_type' => 'unit', 'scope_id' => $this->unitA->id,
            'code' => 'QI-AUDITEE-CREATE', 'title' => 'Tidak boleh membuat',
            'problem_statement' => 'Masalah uji.', 'improvement_plan' => 'Rencana uji.',
            'source_type' => 'institutional_initiative',
        ])->assertForbidden();

        $this->putJson('/api/v1/quality-improvements/' . $program->id, [
            'code' => 'QI-AUDITEE-UPDATE', 'title' => 'Tidak boleh mengubah',
            'problem_statement' => 'Masalah uji.', 'improvement_plan' => 'Rencana uji.',
            'source_type' => 'institutional_initiative',
        ])->assertForbidden();
    }


    public function test_report_and_excel_export_only_include_programs_in_assigned_scope(): void
    {
        $auditee = $this->userWithPermissions(['quality-improvement.view'], 'Auditee');
        $this->assignScope($auditee, 'unit', $this->unitA->id);
        $this->program($auditee, 'QI-REPORT-IN-SCOPE', 'unit', $this->unitA->id);
        $this->program($auditee, 'QI-REPORT-OUTSIDE', 'unit', $this->unitB->id);

        $this->actingAs($auditee)->getJson('/api/v1/quality-improvements/report')
            ->assertOk()
            ->assertJsonPath('summary.total', 1)
            ->assertJsonFragment(['code' => 'QI-REPORT-IN-SCOPE'])
            ->assertJsonMissing(['code' => 'QI-REPORT-OUTSIDE']);

        $response = $this->get('/api/v1/quality-improvements/report/export');
        $response->assertOk();
        $temporaryFile = tempnam(sys_get_temp_dir(), 'simutu-scope-report-');
        file_put_contents($temporaryFile, $response->streamedContent());
        try {
            $workbook = (new XlsxReader())->load($temporaryFile);
            $sheet = $workbook->getActiveSheet();
            $exportedCodes = [];
            for ($row = 9; $row <= $sheet->getHighestRow(); $row++) {
                $exportedCodes[] = $sheet->getCell('A' . $row)->getValue();
            }
            $this->assertContains('QI-REPORT-IN-SCOPE', $exportedCodes);
            $this->assertNotContains('QI-REPORT-OUTSIDE', $exportedCodes);
            $this->assertSame(1, $sheet->getCell('A6')->getValue());
            $workbook->disconnectWorksheets();
        } finally {
            @unlink($temporaryFile);
        }
    }

    public function test_evidence_download_requires_access_to_parent_program_and_matching_evidence(): void
    {
        Storage::fake('local');
        config(['google_drive.enabled' => false]);

        $auditee = $this->userWithPermissions(['quality-improvement.view'], 'Auditee');
        $this->assignScope($auditee, 'unit', $this->unitA->id);
        $inside = $this->program($auditee, 'QI-EVIDENCE-IN', 'unit', $this->unitA->id);
        $outside = $this->program($auditee, 'QI-EVIDENCE-OUT', 'unit', $this->unitB->id);

        $insidePath = 'quality-improvements/' . $inside->id . '/inside.pdf';
        $outsidePath = 'quality-improvements/' . $outside->id . '/outside.pdf';
        Storage::disk('local')->put($insidePath, 'inside evidence');
        Storage::disk('local')->put($outsidePath, 'outside evidence');

        $insideEvidence = QualityImprovementEvidence::create([
            'program_id' => $inside->id, 'file_path' => $insidePath, 'storage_disk' => 'local',
            'original_name' => 'inside.pdf', 'mime_type' => 'application/pdf', 'file_size' => 15,
            'uploaded_by' => $auditee->id,
        ]);
        $outsideEvidence = QualityImprovementEvidence::create([
            'program_id' => $outside->id, 'file_path' => $outsidePath, 'storage_disk' => 'local',
            'original_name' => 'outside.pdf', 'mime_type' => 'application/pdf', 'file_size' => 16,
            'uploaded_by' => $auditee->id,
        ]);

        $this->actingAs($auditee)
            ->get("/api/v1/quality-improvements/{$inside->id}/evidences/{$insideEvidence->id}/download")
            ->assertOk()->assertSee('inside evidence');

        $this->get("/api/v1/quality-improvements/{$outside->id}/evidences/{$outsideEvidence->id}/download")
            ->assertForbidden();

        $this->get("/api/v1/quality-improvements/{$inside->id}/evidences/{$outsideEvidence->id}/download")
            ->assertNotFound();
    }

}
