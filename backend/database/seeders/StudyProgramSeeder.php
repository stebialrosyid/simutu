<?php

namespace Database\Seeders;

use App\Models\Faculty;
use App\Models\Institution;
use App\Models\StudyProgram;
use Illuminate\Database\Seeder;

class StudyProgramSeeder extends Seeder
{
    public function run(): void
    {
        $institution = Institution::firstOrCreate(
            ['institution_code' => 'INST-001'],
            [
                'name' => env('SIMUTU_INSTITUTION_NAME', 'Sekolah Tinggi Ekonomi dan Bisnis Islam Al Rosyid'),
                'address' => env('SIMUTU_INSTITUTION_ADDRESS'),
            ]
        );

        // A neutral parent is used only when the institution has no faculty/unit
        // structure configured yet. It can be replaced with the actual structure later.
        $faculty = Faculty::firstOrCreate(
            ['institution_id' => $institution->id, 'code' => 'UNIT-AKADEMIK'],
            ['name' => 'Unit Akademik (Penampung Program Studi)']
        );

        $programs = [
            ['code' => 'ES', 'pddikti_code' => '60202', 'name' => 'S1 Ekonomi Syariah'],
            ['code' => 'PS', 'pddikti_code' => '61206', 'name' => 'S1 Perbankan Syariah'],
            ['code' => 'MPI', 'pddikti_code' => '86237', 'name' => 'S1 Manajemen Pendidikan Islam'],
            ['code' => 'HKI', 'pddikti_code' => '74230', 'name' => 'S1 Hukum Keluarga Islam (Ahwal Syakhshiyyah)'],
            ['code' => 'HES', 'pddikti_code' => null, 'name' => 'S1 Hukum Ekonomi Syariah'],
        ];

        foreach ($programs as $program) {
            StudyProgram::updateOrCreate(
                ['faculty_id' => $faculty->id, 'code' => $program['code']],
                [
                    'name' => $program['name'],
                    'degree_level' => 'S1',
                    'pddikti_code' => $program['pddikti_code'],
                ]
            );
        }
    }
}
