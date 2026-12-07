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

        // Official STEBIA faculty structure.
        $faculties = [];
        foreach ([
            ['code' => 'FTK', 'name' => 'Fakultas Tarbiyah dan Keguruan'],
            ['code' => 'FSH', 'name' => 'Fakultas Syariah dan Hukum'],
            ['code' => 'FEBI', 'name' => 'Fakultas Ekonomi dan Bisnis Islam'],
        ] as $facultyData) {
            $faculties[$facultyData['code']] = Faculty::updateOrCreate(
                [
                    'institution_id' => $institution->id,
                    'code' => $facultyData['code'],
                ],
                ['name' => $facultyData['name']]
            );
        }

        // Reassign existing programs by their internal code. Existing records are
        // updated in place so their IDs and verified PDDikti codes are preserved.
        $programAssignments = [
            'ES' => 'FEBI',
            'PS' => 'FEBI',
            'MPI' => 'FTK',
            'HKI' => 'FSH',
            'HES' => 'FSH',
        ];

        $programDetails = [
            'ES' => ['name' => 'S1 Ekonomi Syariah', 'pddikti_code' => '60202'],
            'PS' => ['name' => 'S1 Perbankan Syariah', 'pddikti_code' => '61206'],
            'MPI' => ['name' => 'S1 Manajemen Pendidikan Islam', 'pddikti_code' => '86237'],
            'HKI' => ['name' => 'S1 Hukum Keluarga Islam (Ahwal Syakhshiyyah)', 'pddikti_code' => '74230'],
            'HES' => ['name' => 'S1 Hukum Ekonomi Syariah', 'pddikti_code' => null],
        ];

        foreach ($programAssignments as $programCode => $facultyCode) {
            $program = StudyProgram::where('code', $programCode)->first();

            if ($program) {
                $program->faculty_id = $faculties[$facultyCode]->id;
            } else {
                $program = new StudyProgram();
                $program->code = $programCode;
                $program->faculty_id = $faculties[$facultyCode]->id;
                $program->name = $programDetails[$programCode]['name'];
                $program->degree_level = 'S1';
                $program->pddikti_code = $programDetails[$programCode]['pddikti_code'];
            }

            $program->save();
        }

        // The old UNIT-AKADEMIK placeholder is intentionally not deleted here.
        // It can be removed later after confirming it has no other dependencies.
    }
}
