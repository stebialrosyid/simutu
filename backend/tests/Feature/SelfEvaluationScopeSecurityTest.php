<?php

namespace Tests\Feature;

use App\Models\Faculty;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SelfEvaluation;
use App\Models\Standard;
use App\Models\StandardIndicator;
use App\Models\StudyProgram;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SelfEvaluationScopeSecurityTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private Faculty $faculty;
    private Unit $unitA;
    private Unit $unitB;
    private StandardIndicator $indicator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create([
            'name' => 'Institusi Uji Keamanan Evaluasi',
            'institution_code' => 'EVAL-SEC',
        ]);

        $this->faculty = Faculty::create([
            'institution_id' => $this->institution->id,
            'code' => 'FAK-SEC',
            'name' => 'Fakultas Uji',
        ]);

        StudyProgram::create([
            'faculty_id' => $this->faculty->id,
            'code' => 'PRODI-SEC',
            'name' => 'Program Studi Uji',
        ]);

        $this->unitA = Unit::create([
            'institution_id' => $this->institution->id,
            'code' => 'UNIT-SEC-A',
            'name' => 'Unit A',
        ]);

        $this->unitB = Unit::create([
            'institution_id' => $this->institution->id,
            'code' => 'UNIT-SEC-B',
            'name' => 'Unit B',
        ]);

        $standard = Standard::create([
            'institution_id' => $this->institution->id,
            'code' => 'STD-EVAL-SEC',
            'title' => 'Standar Uji Keamanan Evaluasi',
            'status' => 'active',
        ]);

        $this->indicator = StandardIndicator::create([
            'standard_id' => $standard->id,
            'code' => 'IND-EVAL-SEC',
            'statement' => 'Indikator untuk pengujian ruang lingkup.',
        ]);
    }

    private function userWithRole(string $roleName, array $permissions): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $role = Role::firstOrCreate(['name' => $roleName]);

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate(['name' => $permissionName]);
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }

        $user->roles()->syncWithoutDetaching([$role->id]);

        return $user;
    }

    private function assignScope(User $user, string $type, int $id): void
    {
        DB::table('user_ami_scopes')->insert([
            'user_id' => $user->id,
            'auditee_type' => $type,
            'auditee_id' => $id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function evaluation(User $creator, string $scopeType, ?int $scopeId, string $title): SelfEvaluation
    {
        return SelfEvaluation::create([
            'institution_id' => $this->institution->id,
            'scope_type' => $scopeType,
            'scope_id' => $scopeId,
            'title' => $title,
            'period_start' => '2026-12-01',
            'period_end' => '2027-01-31',
            'status' => 'draft',
            'created_by' => $creator->id,
        ]);
    }

    public function test_auditee_list_and_detail_are_limited_to_assigned_unit_scope(): void
    {
        $auditee = $this->userWithRole('Auditee', ['self-evaluation.view', 'self-evaluation.manage']);
        $this->assignScope($auditee, 'unit', $this->unitA->id);

        $ownEvaluation = $this->evaluation($auditee, 'unit', $this->unitA->id, 'Evaluasi Unit A');
        $otherEvaluation = $this->evaluation($auditee, 'unit', $this->unitB->id, 'Evaluasi Unit B');

        $this->actingAs($auditee)
            ->getJson('/api/v1/self-evaluations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['title' => 'Evaluasi Unit A'])
            ->assertJsonMissing(['title' => 'Evaluasi Unit B']);

        $this->getJson("/api/v1/self-evaluations/{$ownEvaluation->id}")
            ->assertOk();

        $this->getJson("/api/v1/self-evaluations/{$otherEvaluation->id}")
            ->assertForbidden();
    }

    public function test_auditee_cannot_create_or_reassign_evaluation_outside_assigned_scope(): void
    {
        $auditee = $this->userWithRole('Auditee', ['self-evaluation.view', 'self-evaluation.manage']);
        $this->assignScope($auditee, 'unit', $this->unitA->id);
        $evaluation = $this->evaluation($auditee, 'unit', $this->unitA->id, 'Evaluasi Milik Unit A');

        $this->actingAs($auditee)
            ->postJson('/api/v1/self-evaluations', [
                'institution_id' => $this->institution->id,
                'scope_type' => 'unit',
                'scope_id' => $this->unitB->id,
                'title' => 'Evaluasi Unit Lain',
                'period_start' => '2026-12-01',
                'period_end' => '2027-01-31',
            ])
            ->assertForbidden();

        $this->putJson("/api/v1/self-evaluations/{$evaluation->id}", [
            'scope_type' => 'unit',
            'scope_id' => $this->unitB->id,
        ])->assertForbidden();
    }

    public function test_unit_scoped_evaluation_rejects_result_for_another_unit(): void
    {
        $auditee = $this->userWithRole('Auditee', ['self-evaluation.view', 'self-evaluation.manage']);
        $this->assignScope($auditee, 'unit', $this->unitA->id);
        $evaluation = $this->evaluation($auditee, 'unit', $this->unitA->id, 'Evaluasi Unit A');

        $this->actingAs($auditee)
            ->postJson("/api/v1/self-evaluations/{$evaluation->id}/results", [
                'standard_indicator_id' => $this->indicator->id,
                'unit_id' => $this->unitB->id,
                'achievement_status' => 'achieved',
                'narrative' => 'Percobaan mengirim hasil untuk unit lain.',
            ])
            ->assertUnprocessable();
    }

    public function test_reviewer_can_read_but_cannot_modify_self_evaluation(): void
    {
        $creator = $this->userWithRole('Auditee', ['self-evaluation.view', 'self-evaluation.manage']);
        $this->assignScope($creator, 'unit', $this->unitA->id);
        $evaluation = $this->evaluation($creator, 'unit', $this->unitA->id, 'Evaluasi untuk Reviewer');

        $reviewer = $this->userWithRole('Reviewer', ['self-evaluation.view', 'self-evaluation.review']);

        $this->actingAs($reviewer)
            ->getJson("/api/v1/self-evaluations/{$evaluation->id}")
            ->assertOk();

        $this->putJson("/api/v1/self-evaluations/{$evaluation->id}", [
            'title' => 'Perubahan oleh Reviewer',
        ])->assertForbidden();
    }

    public function test_reviewer_cannot_review_an_evaluation_they_created(): void
    {
        $reviewer = $this->userWithRole('Reviewer', ['self-evaluation.view', 'self-evaluation.review']);
        $evaluation = $this->evaluation($reviewer, 'institution', null, 'Evaluasi yang dibuat Reviewer');
        $evaluation->update(['status' => 'submitted']);

        $this->actingAs($reviewer)
            ->postJson("/api/v1/self-evaluations/{$evaluation->id}/review", [
                'decision' => 'verified',
                'review_notes' => 'Tidak boleh meninjau evaluasi sendiri.',
            ])
            ->assertForbidden();
    }
}
