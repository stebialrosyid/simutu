<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RtmApiTest extends TestCase
{
    use RefreshDatabase;

    private function userWithPermissions(array $permissions, string $roleName): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => $roleName]);
        foreach ($permissions as $permission) {
            $record = Permission::firstOrCreate(['name' => $permission]);
            $role->permissions()->attach($record);
        }
        $user->roles()->attach($role);
        return $user;
    }

    public function test_manager_can_create_meeting_and_record_decisions_and_followup(): void
    {
        $institution = Institution::create(['name' => 'STEBIA', 'institution_code' => 'RTM-01']);
        $manager = $this->userWithPermissions(['rtm.view', 'rtm.manage'], 'Admin SPMI');
        $responsible = User::factory()->create();

        $created = $this->actingAs($manager)->postJson('/api/v1/rtm/meetings', [
            'institution_id' => $institution->id,
            'code' => 'RTM-2027-001',
            'title' => 'Rapat Tinjauan Manajemen',
            'academic_year' => '2026/2027',
            'meeting_date' => '2027-01-15',
            'agenda' => 'Pembahasan hasil AMI.',
            'participants' => [['user_id' => $responsible->id, 'name' => $responsible->name]],
        ])->assertCreated()->assertJsonPath('data.status', 'draft');

        $meetingId = $created->json('data.id');

        $this->patchJson("/api/v1/rtm/meetings/{$meetingId}/status", ['status' => 'scheduled'])
            ->assertOk()->assertJsonPath('data.status', 'scheduled');

        $this->patchJson("/api/v1/rtm/meetings/{$meetingId}/status", [
            'status' => 'held',
            'minutes' => 'Rapat membahas hasil audit.',
            'conclusion' => 'Perlu penguatan monitoring.',
        ])->assertOk()->assertJsonPath('data.status', 'held');

        $action = $this->postJson("/api/v1/rtm/meetings/{$meetingId}/actions", [
            'title' => 'Penguatan monitoring',
            'decision' => 'Unit terkait menyusun laporan monitoring berkala.',
            'responsible_user_id' => $responsible->id,
            'due_date' => '2027-02-15',
        ])->assertCreated()->assertJsonPath('data.status', 'planned');

        $actionId = $action->json('data.id');
        $this->putJson("/api/v1/rtm/meetings/{$meetingId}/actions/{$actionId}", [
            'status' => 'completed',
            'progress_notes' => 'Laporan telah disusun.',
        ])->assertOk()->assertJsonPath('data.status', 'completed');

        $reviewer = $this->userWithPermissions(['rtm.view', 'rtm.review'], 'Reviewer');
        $this->actingAs($reviewer)->postJson("/api/v1/rtm/meetings/{$meetingId}/approve")
            ->assertOk()->assertJsonPath('data.status', 'approved');
        $this->postJson("/api/v1/rtm/meetings/{$meetingId}/actions/{$actionId}/verify")
            ->assertOk()->assertJsonPath('data.status', 'verified');
    }

    public function test_super_admin_has_full_rtm_access_without_explicit_permissions(): void
    {
        $institution = Institution::create(['name' => 'STEBIA', 'institution_code' => 'RTM-SA']);
        $superAdmin = $this->userWithPermissions([], 'Super Admin');

        $this->actingAs($superAdmin)->getJson('/api/v1/rtm/meetings')->assertOk();

        $this->postJson('/api/v1/rtm/meetings', [
            'institution_id' => $institution->id,
            'code' => 'RTM-SA-001',
            'title' => 'Rapat Super Admin',
            'meeting_date' => '2027-01-15',
        ])->assertCreated()->assertJsonPath('data.status', 'draft');
    }

    public function test_user_without_rtm_permission_cannot_view_meetings(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->getJson('/api/v1/rtm/meetings')->assertForbidden();
    }

    public function test_meeting_status_must_follow_the_defined_sequence(): void
    {
        $institution = Institution::create(['name' => 'STEBIA', 'institution_code' => 'RTM-02']);
        $manager = $this->userWithPermissions(['rtm.view', 'rtm.manage'], 'Admin SPMI');
        $meeting = \App\Models\RtmMeeting::create([
            'institution_id' => $institution->id,
            'code' => 'RTM-2027-002',
            'title' => 'Rapat Uji',
            'meeting_date' => '2027-01-15',
            'created_by' => $manager->id,
        ]);

        $this->actingAs($manager)->patchJson("/api/v1/rtm/meetings/{$meeting->id}/status", ['status' => 'held'])
            ->assertUnprocessable();
    }
}
