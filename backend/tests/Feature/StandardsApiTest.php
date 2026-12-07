<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Role;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StandardsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_create_standard_and_indicator(): void
    {
        $institution = Institution::create(['name' => 'Institut Uji', 'institution_code' => 'TEST-01']);
        $user = User::factory()->create(['is_active' => true]);
        $role = Role::create(['name' => 'Pengelola Mutu']);
        $permission = Permission::create(['name' => 'standards.manage']);
        $role->permissions()->attach($permission);
        $user->roles()->attach($role);

        $response = $this->actingAs($user)->postJson('/api/v1/standards', [
            'institution_id' => $institution->id,
            'code' => 'STD-001',
            'title' => 'Standar Pendidikan',
            'category' => 'SN Dikti',
        ]);

        $response->assertCreated()->assertJsonPath('code', 'STD-001');
        $standardId = $response->json('id');

        $this->actingAs($user)->postJson("/api/v1/standards/{$standardId}/indicators", [
            'code' => 'IND-001',
            'statement' => 'Program studi memiliki kurikulum yang ditinjau berkala.',
            'evidence_required' => true,
        ])->assertCreated()->assertJsonPath('code', 'IND-001');
    }

    public function test_user_without_permission_cannot_manage_standards(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user)->postJson('/api/v1/standards', [
            'institution_id' => 1,
            'code' => 'STD-001',
            'title' => 'Standar Pendidikan',
        ])->assertForbidden();
    }
}
