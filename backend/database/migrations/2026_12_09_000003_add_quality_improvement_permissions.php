<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $permissions = [
            'quality-improvement.view' => 'Melihat program peningkatan mutu',
            'quality-improvement.manage' => 'Mengelola program dan pelaksanaan peningkatan mutu',
            'quality-improvement.review' => 'Mengevaluasi efektivitas peningkatan mutu',
        ];

        foreach ($permissions as $name => $description) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $name],
                ['description' => $description, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        $rolePermissions = [
            'Admin SPMI' => array_keys($permissions),
            'Reviewer' => ['quality-improvement.view', 'quality-improvement.review'],
            'Auditor' => ['quality-improvement.view'],
            'Auditee' => ['quality-improvement.view'],
        ];

        foreach ($rolePermissions as $roleName => $permissionNames) {
            $roleId = DB::table('roles')->where('name', $roleName)->value('id');
            if (!$roleId) continue;

            $permissionIds = DB::table('permissions')->whereIn('name', $permissionNames)->pluck('id');
            foreach ($permissionIds as $permissionId) {
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $permissionId],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }

    public function down(): void
    {
        $names = ['quality-improvement.view', 'quality-improvement.manage', 'quality-improvement.review'];
        $ids = DB::table('permissions')->whereIn('name', $names)->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('name', $names)->delete();
    }
};
