<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\Institution;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $institution = Institution::firstOrCreate(
            ['institution_code' => 'INST-001'],
            ['name' => env('SIMUTU_INSTITUTION_NAME', 'Institut Contoh'), 'address' => env('SIMUTU_INSTITUTION_ADDRESS', 'Alamat Institut')]
        );

        $permissions = [
            'dashboard.view' => 'Melihat dashboard',
            'master-data.view' => 'Melihat master data',
            'master-data.manage' => 'Mengelola master data',
            'standards.view' => 'Melihat standar mutu',
            'standards.manage' => 'Mengelola standar mutu',
            'self-evaluation.view' => 'Melihat evaluasi diri',
            'self-evaluation.manage' => 'Mengelola pengisian evaluasi diri',
            'self-evaluation.review' => 'Meninjau evaluasi diri',
            'audit.view' => 'Melihat modul Audit Mutu Internal',
            'audit.manage' => 'Mengelola siklus dan penugasan audit',
            'audit.perform' => 'Melaksanakan pemeriksaan instrumen audit',
            'audit.followup' => 'Mengelola tindak lanjut temuan audit',
            'audit.review' => 'Meninjau hasil audit dan memverifikasi tindak lanjut',
            'rtm.view' => 'Melihat Rapat Tinjauan Manajemen',
            'rtm.manage' => 'Mengelola rapat dan keputusan RTM',
            'rtm.review' => 'Mengesahkan rapat dan memverifikasi tindak lanjut RTM',\n            'quality-improvement.view' => 'Melihat program peningkatan mutu',\n            'quality-improvement.manage' => 'Mengelola program dan pelaksanaan peningkatan mutu',\n            'quality-improvement.review' => 'Mengevaluasi efektivitas peningkatan mutu',
            'users.view' => 'Melihat akun dan peran pengguna',
            'users.manage' => 'Mengelola akun dan peran pengguna',
            'reports.view' => 'Melihat laporan',
        ];

        foreach ($permissions as $name => $description) {
            Permission::firstOrCreate(['name' => $name], ['description' => $description]);
        }

        $allPermissions = Permission::pluck('id');
        $roleDefinitions = [
            'Super Admin' => [
                'description' => 'Administrator dengan kendali penuh seluruh sistem.',
                'permissions' => '*',
            ],
            'Admin SPMI' => [
                'description' => 'Mengelola kegiatan penjaminan mutu dan administrasi AMI.',
                'permissions' => ['dashboard.view', 'master-data.view', 'standards.view', 'self-evaluation.view', 'self-evaluation.manage', 'self-evaluation.review', 'audit.view', 'audit.manage', 'reports.view', 'rtm.view', 'rtm.manage', 'rtm.review', 'quality-improvement.view', 'quality-improvement.manage', 'quality-improvement.review'],
            ],
            'Auditor' => [
                'description' => 'Melaksanakan audit sesuai penugasan yang diberikan.',
                'permissions' => ['dashboard.view', 'master-data.view', 'standards.view', 'audit.view', 'audit.perform', 'quality-improvement.view'],
            ],
            'Reviewer' => [
                'description' => 'Meninjau hasil audit dan memverifikasi tindak lanjut.',
                'permissions' => ['dashboard.view', 'self-evaluation.view', 'self-evaluation.review', 'audit.view', 'audit.review', 'reports.view', 'rtm.view', 'rtm.review', 'quality-improvement.view', 'quality-improvement.review'],
            ],
            'Auditee' => [
                'description' => 'Menindaklanjuti temuan audit sesuai ruang lingkup unitnya.',
                'permissions' => ['dashboard.view', 'standards.view', 'self-evaluation.view', 'self-evaluation.manage', 'audit.view', 'audit.followup', 'quality-improvement.view'],
            ],
        ];

        foreach ($roleDefinitions as $name => $definition) {
            $role = Role::firstOrCreate(['name' => $name], ['description' => $definition['description']]);
            $permissionIds = $definition['permissions'] === '*'
                ? $allPermissions->all()
                : Permission::whereIn('name', $definition['permissions'])->pluck('id')->all();
            $role->permissions()->sync($permissionIds);
        }

        $role = Role::where('name', 'Super Admin')->firstOrFail();

        $this->call(StudyProgramSeeder::class);

        // Never create a predictable administrator account in production.
        if (app()->environment(['local', 'testing']) && env('SIMUTU_SEED_DEMO_ADMIN', true)) {
            $user = User::firstOrCreate(
                ['email' => env('SIMUTU_DEMO_ADMIN_EMAIL', 'admin@simutu.test')],
                [
                    'name' => 'Administrator SIMUTU',
                    'password' => env('SIMUTU_DEMO_ADMIN_PASSWORD', 'ChangeMe123!'),
                    'is_active' => true,
                ]
            );
            $user->roles()->syncWithoutDetaching([$role->id]);
        }
    }
}
