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
            'audit.manage' => 'Mengelola siklus dan pelaksanaan audit',
            'audit.review' => 'Meninjau hasil audit dan memverifikasi tindak lanjut',
            'reports.view' => 'Melihat laporan',
        ];

        foreach ($permissions as $name => $description) {
            Permission::firstOrCreate(['name' => $name], ['description' => $description]);
        }

        $role = Role::firstOrCreate(['name' => 'Super Admin'], ['description' => 'Administrator sistem']);
        $role->permissions()->sync(Permission::pluck('id'));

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
