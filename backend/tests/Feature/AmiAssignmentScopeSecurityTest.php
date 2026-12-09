<?php

namespace Tests\Feature;

use App\Models\AmiAssignment;
use App\Models\AmiChecklistItem;
use App\Models\AmiCycle;
use App\Models\AmiFinding;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AmiAssignmentScopeSecurityTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create([
            'name' => 'STEBIA Test',
            'institution_code' => 'AMI-SECURITY',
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

        $user->roles()->attach($role);

        return $user;
    }

    private function cycle(string $code = 'AMI-SEC-001'): AmiCycle
    {
        return AmiCycle::create([
            'institution_id' => $this->institution->id,
            'code' => $code,
            'title' => 'Audit keamanan ruang lingkup',
            'academic_year' => '2026/2027',
            'period_start' => '2026-12-01',
            'period_end' => '2027-01-31',
            'status' => 'in_progress',
            'created_by' => User::factory()->create()->id,
        ]);
    }

    private function assignment(AmiCycle $cycle, string $type = 'institution', ?int $unitId = null): AmiAssignment
    {
        return $cycle->assignments()->create([
            'auditee_type' => $type,
            'unit_id' => $unitId,
            'status' => 'submitted',
        ]);
    }

    private function checklist(AmiAssignment $assignment): AmiChecklistItem
    {
        return $assignment->checklistItems()->create([
            'standard_code' => 'STD-SEC',
            'indicator_code' => 'IND-001',
            'indicator_statement' => 'Indikator pengujian keamanan.',
        ]);
    }

    public function test_auditor_can_only_open_and_update_assignments_in_their_audit_team(): void
    {
        $cycle = $this->cycle();
        $assignmentA = $this->assignment($cycle);
        $assignmentB = $this->assignment($cycle);
        $itemB = $this->checklist($assignmentB);

        $assignedAuditor = $this->userWithRole('Auditor', ['audit.view', 'audit.perform']);
        $otherAuditor = $this->userWithRole('Auditor', ['audit.view', 'audit.perform']);

        $assignmentA->auditors()->attach($assignedAuditor->id, ['role' => 'lead']);
        $assignmentB->auditors()->attach($otherAuditor->id, ['role' => 'lead']);

        $this->actingAs($assignedAuditor)
            ->getJson("/api/v1/ami/assignments/{$assignmentA->id}")
            ->assertOk();

        $this->getJson("/api/v1/ami/assignments/{$assignmentB->id}")
            ->assertForbidden();

        $this->putJson("/api/v1/ami/assignments/{$assignmentB->id}/checklist/{$itemB->id}", [
            'assessment_status' => 'compliant',
            'auditor_notes' => 'Tidak berwenang.',
        ])->assertForbidden();
    }

    public function test_auditor_cycle_and_findings_lists_are_limited_to_their_assignments(): void
    {
        $cycle = $this->cycle('AMI-SEC-LIST');
        $assignmentA = $this->assignment($cycle);
        $assignmentB = $this->assignment($cycle);

        $auditor = $this->userWithRole('Auditor', ['audit.view']);
        $assignmentA->auditors()->attach($auditor->id, ['role' => 'lead']);

        AmiFinding::create([
            'ami_assignment_id' => $assignmentA->id,
            'finding_code' => 'TEM-001',
            'finding_type' => 'minor_nc',
            'title' => 'Temuan dalam ruang lingkup',
            'description' => 'Temuan yang boleh dilihat.',
            'created_by' => $auditor->id,
        ]);
        AmiFinding::create([
            'ami_assignment_id' => $assignmentB->id,
            'finding_code' => 'TEM-002',
            'finding_type' => 'minor_nc',
            'title' => 'Temuan di luar ruang lingkup',
            'description' => 'Temuan yang tidak boleh dilihat.',
            'created_by' => $auditor->id,
        ]);

        $this->actingAs($auditor)
            ->getJson('/api/v1/ami/cycles')
            ->assertOk()
            ->assertJsonPath('data.0.assignments_count', 1);

        $this->getJson("/api/v1/ami/cycles/{$cycle->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.assignments');

        $this->getJson('/api/v1/ami/findings')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonFragment(['finding_code' => 'TEM-001'])
            ->assertJsonMissing(['finding_code' => 'TEM-002']);
    }

    public function test_auditee_can_only_open_assignments_within_their_unit_scope(): void
    {
        $unitA = Unit::create([
            'institution_id' => $this->institution->id,
            'code' => 'UNIT-A',
            'name' => 'Unit A',
        ]);
        $unitB = Unit::create([
            'institution_id' => $this->institution->id,
            'code' => 'UNIT-B',
            'name' => 'Unit B',
        ]);
        $cycle = $this->cycle('AMI-SEC-AUDITEE');
        $assignmentA = $this->assignment($cycle, 'unit', $unitA->id);
        $assignmentB = $this->assignment($cycle, 'unit', $unitB->id);

        $auditee = $this->userWithRole('Auditee', ['audit.view', 'audit.followup']);
        DB::table('user_ami_scopes')->insert([
            'user_id' => $auditee->id,
            'auditee_type' => 'unit',
            'auditee_id' => $unitA->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($auditee)
            ->getJson("/api/v1/ami/assignments/{$assignmentA->id}")
            ->assertOk();

        $this->getJson("/api/v1/ami/assignments/{$assignmentB->id}")
            ->assertForbidden();
    }

    public function test_auditee_cannot_change_a_finding_assigned_to_another_action_owner(): void
    {
        $unit = Unit::create([
            'institution_id' => $this->institution->id,
            'code' => 'UNIT-OWNER',
            'name' => 'Unit Pemilik Temuan',
        ]);
        $cycle = $this->cycle('AMI-SEC-OWNER');
        $assignment = $this->assignment($cycle, 'unit', $unit->id);
        $auditee = $this->userWithRole('Auditee', ['audit.view', 'audit.followup']);
        $otherOwner = User::factory()->create();

        DB::table('user_ami_scopes')->insert([
            'user_id' => $auditee->id,
            'auditee_type' => 'unit',
            'auditee_id' => $unit->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $finding = AmiFinding::create([
            'ami_assignment_id' => $assignment->id,
            'finding_code' => 'TEM-OWNER',
            'finding_type' => 'minor_nc',
            'title' => 'Temuan dengan penanggung jawab lain',
            'description' => 'Pengujian pembatasan penanggung jawab.',
            'action_owner_id' => $otherOwner->id,
            'created_by' => $otherOwner->id,
        ]);

        $this->actingAs($auditee)
            ->putJson("/api/v1/ami/findings/{$finding->id}/action", [
                'corrective_action' => 'Perbaikan yang tidak berwenang.',
                'action_owner_id' => $auditee->id,
                'due_date' => '2027-01-31',
                'status' => 'in_progress',
            ])
            ->assertForbidden();
    }

    public function test_reviewer_cannot_review_an_assignment_they_audited_but_can_review_an_independent_assignment(): void
    {
        $cycle = $this->cycle('AMI-SEC-REVIEW');
        $selfAudited = $this->assignment($cycle);
        $independent = $this->assignment($cycle);

        $reviewer = $this->userWithRole('Reviewer', ['audit.view', 'audit.review']);
        $selfAudited->auditors()->attach($reviewer->id, ['role' => 'lead']);

        $this->actingAs($reviewer)
            ->postJson("/api/v1/ami/assignments/{$selfAudited->id}/review", [
                'decision' => 'reviewed',
            ])
            ->assertForbidden();

        $this->postJson("/api/v1/ami/assignments/{$independent->id}/review", [
            'decision' => 'reviewed',
        ])->assertOk()->assertJsonPath('data.status', 'reviewed');
    }

    public function test_reviewer_cannot_edit_audit_checklist(): void
    {
        $cycle = $this->cycle('AMI-SEC-REVIEW-EDIT');
        $assignment = $this->assignment($cycle);
        $item = $this->checklist($assignment);
        $reviewer = $this->userWithRole('Reviewer', ['audit.view', 'audit.review']);

        $this->actingAs($reviewer)
            ->putJson("/api/v1/ami/assignments/{$assignment->id}/checklist/{$item->id}", [
                'assessment_status' => 'compliant',
            ])
            ->assertForbidden();
    }
}
