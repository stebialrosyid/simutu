<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\Institution;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $institution = Institution::firstOrCreate(
            ['institution_code' => 'INST-001'],
            ['name' => 'Institut Contoh', 'address' => 'Alamat Institut']
        );

        $permissions = [
            'dashboard.view' => 'Melihat dashboard',
            'master-data.view' => 'Melihat master data',
            'master-data.manage' => 'Mengelola master data',
            'standards.view' => 'Melihat standar mutu',
            'standards.manage' => 'Mengelola standar mutu',
            'audit.manage' => 'Mengelola audit',
            'reports.view' => 'Melihat laporan',
        ];

        foreach ($permissions as $name => $description) {
            Permission::firstOrCreate(['name' => $name], ['description' => $description]);
        }

        $role = Role::firstOrCreate(['name' => 'Super Admin'], ['description' => 'Administrator sistem']);
        $role->permissions()->sync(Permission::pluck('id'));

        $user = User::firstOrCreate(
            ['email' => 'admin@simutu.test'],
            ['name' => 'Administrator SIMUTU', 'password' => Hash::make('ChangeMe123!'), 'is_active' => true]
        );
        $user->roles()->syncWithoutDetaching([$role->id]);
    }
}
