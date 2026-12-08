<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QualityImprovementApiTest extends TestCase
{
    use RefreshDatabase;

    private function userWithPermissions(array $permissions, string $roleName): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => $roleName]);
        foreach ($permissions as $name) {
            $permission = Permission::firstOrCreate(['name' => $name]);
            $role->permissions()->attach($permission);
        }
        $user->roles()->attach($role);
        return $user;
    }

    public function test_manager_can_create_and_complete_a_quality_improvement_program(): void
    {
        $institution = Institution::create(['name' => 'STEBIA', 'institution_code' => 'PM-01']);
        $manager = $this->userWithPermissions(['quality-improvement.view', 'quality-improvement.manage'], 'Admin SPMI');

        $created = $this->actingAs($manager)->postJson('/api/v1/quality-improvements', [
            'institution_id' => $institution->id,
            'code' => 'PM-2026-001',
            'title' => 'Penguatan monitoring standar',
            'problem_statement' => 'Monitoring capaian standar belum konsisten.',
            'improvement_plan' => 'Menyusun jadwal dan instrumen monitoring berkala.',
            'source_type' => 'institutional_initiative',
            'source_label' => 'Rencana peningkatan mutu tahunan',
            'baseline' => 'Monitoring belum terjadwal.',
            'target' => 'Monitoring terlaksana setiap semester.',
            'success_indicator' => 'Laporan monitoring tersedia.',
        ])->assertCreated()->assertJsonPath('data.status', 'proposed');

        $id = $created->json('data.id');

        $this->patchJson("/api/v1/quality-improvements/{$id}/status", ['status' => 'approved'])
            ->assertOk()->assertJsonPath('data.status', 'approved');
        $this->patchJson("/api/v1/quality-improvements/{$id}/status", ['status' => 'in_progress'])
            ->assertOk()->assertJsonPath('data.status', 'in_progress');

        $this->postJson("/api/v1/quality-improvements/{$id}/progress", [
            'note' => 'Rapat koordinasi awal telah dilaksanakan dan jadwal monitoring disusun.',
        ])->assertCreated()->assertJsonPath('data.note', 'Rapat koordinasi awal telah dilaksanakan dan jadwal monitoring disusun.');

        $this->getJson("/api/v1/quality-improvements/{$id}")
            ->assertOk()
            ->assertJsonPath('data.progress_entries.0.note', 'Rapat koordinasi awal telah dilaksanakan dan jadwal monitoring disusun.');

        $this->patchJson("/api/v1/quality-improvements/{$id}/status", [
            'status' => 'completed',
            'result_description' => 'Jadwal monitoring telah ditetapkan dan dilaksanakan.',
        ])->assertOk()->assertJsonPath('data.status', 'completed');

        $reviewer = $this->userWithPermissions(['quality-improvement.view', 'quality-improvement.review'], 'Reviewer');
        $this->actingAs($reviewer)->postJson("/api/v1/quality-improvements/{$id}/evaluate", [
            'effectiveness_evaluation' => 'Monitoring terlaksana sesuai jadwal dan hasilnya terdokumentasi.',
            'target_achieved' => true,
        ])->assertOk()->assertJsonPath('data.status', 'evaluated')
          ->assertJsonPath('data.target_achieved', true);
    }

    public function test_user_without_quality_improvement_permission_cannot_view_programs(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->getJson('/api/v1/quality-improvements')->assertForbidden();
    }

    public function test_program_status_cannot_skip_approval_and_execution(): void
    {
        $institution = Institution::create(['name' => 'STEBIA', 'institution_code' => 'PM-02']);
        $manager = $this->userWithPermissions(['quality-improvement.view', 'quality-improvement.manage'], 'Admin SPMI');
        $created = $this->actingAs($manager)->postJson('/api/v1/quality-improvements', [
            'institution_id' => $institution->id,
            'code' => 'PM-2026-002',
            'title' => 'Program uji',
            'problem_statement' => 'Permasalahan uji.',
            'improvement_plan' => 'Rencana uji.',
            'source_type' => 'institutional_initiative',
        ])->assertCreated();

        $this->patchJson('/api/v1/quality-improvements/' . $created->json('data.id') . '/status', [
            'status' => 'completed',
            'result_description' => 'Hasil uji.',
        ])->assertUnprocessable();
    }
}
