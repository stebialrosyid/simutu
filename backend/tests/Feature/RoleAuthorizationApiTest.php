<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAuthorizationApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function userForRole(string $roleName): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::where('name', $roleName)->firstOrFail());
        return $user;
    }

    public function test_seeded_roles_have_the_expected_permission_boundaries(): void
    {
        $expected = [
            'Super Admin' => '*',
            'Admin SPMI' => [
                'dashboard.view', 'master-data.view', 'standards.view',
                'self-evaluation.view', 'self-evaluation.manage', 'self-evaluation.review',
                'audit.view', 'audit.manage', 'reports.view',
                'rtm.view', 'rtm.manage', 'rtm.review',
                'quality-improvement.view', 'quality-improvement.manage', 'quality-improvement.review',
            ],
            'Auditor' => [
                'dashboard.view', 'master-data.view', 'standards.view',
                'audit.view', 'audit.perform', 'quality-improvement.view',
            ],
            'Reviewer' => [
                'dashboard.view', 'self-evaluation.view', 'self-evaluation.review',
                'audit.view', 'audit.review', 'reports.view',
                'rtm.view', 'rtm.review', 'quality-improvement.view', 'quality-improvement.review',
            ],
            'Auditee' => [
                'dashboard.view', 'standards.view', 'self-evaluation.view',
                'self-evaluation.manage', 'audit.view', 'audit.followup',
                'quality-improvement.view',
            ],
        ];

        foreach ($expected as $roleName => $permissions) {
            $role = Role::where('name', $roleName)->firstOrFail();
            if ($permissions === '*') {
                $this->assertSame(
                    \App\Models\Permission::count(),
                    $role->permissions()->count(),
                    $roleName . ' harus memiliki seluruh permission.'
                );
                continue;
            }

            $actual = $role->permissions()->orderBy('name')->pluck('name')->all();
            sort($permissions);
            $this->assertSame($permissions, $actual, 'Pemetaan permission ' . $roleName . ' berubah.');
        }
    }

    public function test_only_super_admin_can_list_and_manage_user_accounts(): void
    {
        $superAdmin = User::where('email', 'admin@simutu.test')->firstOrFail();

        $this->actingAs($superAdmin)->getJson('/api/v1/users')->assertOk();

        foreach (['Admin SPMI', 'Auditor', 'Reviewer', 'Auditee'] as $roleName) {
            $user = $this->userForRole($roleName);

            $this->actingAs($user)->getJson('/api/v1/users')->assertForbidden();
            $this->actingAs($user)->postJson('/api/v1/users', [])->assertForbidden();
        }
    }

    public function test_admin_spmi_can_manage_quality_work_but_cannot_manage_standards_or_users(): void
    {
        $admin = $this->userForRole('Admin SPMI');

        $this->actingAs($admin)->getJson('/api/v1/ami/options')->assertOk();
        $this->actingAs($admin)->postJson('/api/v1/standards', [])->assertForbidden();
        $this->actingAs($admin)->getJson('/api/v1/users')->assertForbidden();
    }

    public function test_auditor_can_read_standards_and_ami_but_cannot_manage_audit_cycles(): void
    {
        $auditor = $this->userForRole('Auditor');

        $this->actingAs($auditor)->getJson('/api/v1/standards')->assertOk();
        $this->actingAs($auditor)->getJson('/api/v1/ami/options')->assertOk();
        $this->actingAs($auditor)->postJson('/api/v1/ami/cycles', [])->assertForbidden();
    }

    public function test_reviewer_can_review_but_cannot_perform_audit_or_manage_users(): void
    {
        $reviewer = $this->userForRole('Reviewer');

        $this->actingAs($reviewer)->getJson('/api/v1/ami/options')->assertOk();
        $this->actingAs($reviewer)->postJson('/api/v1/ami/cycles', [])->assertForbidden();
        $this->actingAs($reviewer)->getJson('/api/v1/standards')->assertForbidden();
        $this->actingAs($reviewer)->getJson('/api/v1/users')->assertForbidden();
    }

    public function test_auditee_can_access_read_only_quality_context_but_cannot_manage_audit_or_users(): void
    {
        $auditee = $this->userForRole('Auditee');

        $this->actingAs($auditee)->getJson('/api/v1/standards')->assertOk();
        $this->actingAs($auditee)->getJson('/api/v1/ami/options')->assertOk();
        $this->actingAs($auditee)->postJson('/api/v1/ami/cycles', [])->assertForbidden();
        $this->actingAs($auditee)->getJson('/api/v1/users')->assertForbidden();
    }
}
