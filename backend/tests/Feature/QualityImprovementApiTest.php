<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\QualityImprovementEvidence;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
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

    public function test_manager_can_add_progress_history_and_view_it_on_program_detail(): void
    {
        $institution = Institution::create(['name' => 'STEBIA', 'institution_code' => 'PM-03']);
        $manager = $this->userWithPermissions(['quality-improvement.view', 'quality-improvement.manage'], 'Admin SPMI');
        $created = $this->actingAs($manager)->postJson('/api/v1/quality-improvements', [
            'institution_id' => $institution->id,
            'code' => 'PM-2026-003',
            'title' => 'Peningkatan layanan akademik',
            'problem_statement' => 'Waktu layanan belum konsisten.',
            'improvement_plan' => 'Menerapkan standar waktu layanan.',
            'source_type' => 'institutional_initiative',
        ])->assertCreated();

        $id = $created->json('data.id');
        $this->patchJson("/api/v1/quality-improvements/{$id}/status", ['status' => 'approved'])->assertOk();
        $this->patchJson("/api/v1/quality-improvements/{$id}/status", ['status' => 'in_progress'])->assertOk();

        $this->postJson("/api/v1/quality-improvements/{$id}/progress", [
            'progress_date' => '2026-12-09',
            'progress_percent' => 35,
            'notes' => 'SOP layanan telah disusun dan sedang ditinjau.',
        ])->assertCreated()->assertJsonPath('data.progress_percent', 35);

        $this->getJson("/api/v1/quality-improvements/{$id}")
            ->assertOk()
            ->assertJsonPath('data.progress_updates.0.progress_percent', 35)
            ->assertJsonPath('data.progress_updates.0.creator.name', $manager->name);
    }

    public function test_progress_history_cannot_be_added_before_program_is_in_progress(): void
    {
        $institution = Institution::create(['name' => 'STEBIA', 'institution_code' => 'PM-04']);
        $manager = $this->userWithPermissions(['quality-improvement.view', 'quality-improvement.manage'], 'Admin SPMI');
        $created = $this->actingAs($manager)->postJson('/api/v1/quality-improvements', [
            'institution_id' => $institution->id,
            'code' => 'PM-2026-004',
            'title' => 'Program uji progres',
            'problem_statement' => 'Permasalahan uji.',
            'improvement_plan' => 'Rencana uji.',
            'source_type' => 'institutional_initiative',
        ])->assertCreated();

        $this->postJson('/api/v1/quality-improvements/' . $created->json('data.id') . '/progress', [
            'progress_date' => '2026-12-09',
            'progress_percent' => 10,
            'notes' => 'Catatan progres uji.',
        ])->assertUnprocessable();
    }


    public function test_manager_can_update_program_without_losing_progress_history(): void
    {
        $institution = Institution::create(['name' => 'STEBIA', 'institution_code' => 'PM-05']);
        $manager = $this->userWithPermissions(['quality-improvement.view', 'quality-improvement.manage'], 'Admin SPMI');
        $created = $this->actingAs($manager)->postJson('/api/v1/quality-improvements', [
            'institution_id' => $institution->id,
            'code' => 'PM-2026-005',
            'title' => 'Program awal',
            'problem_statement' => 'Masalah awal.',
            'improvement_plan' => 'Rencana awal.',
            'source_type' => 'institutional_initiative',
            'source_label' => 'Rencana kerja institusi',
        ])->assertCreated();

        $id = $created->json('data.id');
        $this->patchJson("/api/v1/quality-improvements/{$id}/status", ['status' => 'approved'])->assertOk();
        $this->patchJson("/api/v1/quality-improvements/{$id}/status", ['status' => 'in_progress'])->assertOk();
        $this->postJson("/api/v1/quality-improvements/{$id}/progress", [
            'progress_date' => '2026-12-09',
            'progress_percent' => 25,
            'notes' => 'Progres awal sudah dicatat.',
        ])->assertCreated();

        $this->putJson("/api/v1/quality-improvements/{$id}", [
            'institution_id' => $institution->id,
            'code' => 'PM-2026-005',
            'title' => 'Program yang diperbarui',
            'problem_statement' => 'Masalah telah diperjelas.',
            'improvement_plan' => 'Rencana telah diperbarui.',
            'source_type' => 'institutional_initiative',
            'source_label' => 'Rencana kerja institusi yang diperbarui',
            'baseline' => 'Kondisi awal terdokumentasi.',
            'target' => 'Target baru tercapai.',
            'success_indicator' => 'Dokumen monitoring tersedia.',
        ])->assertOk()
          ->assertJsonPath('data.title', 'Program yang diperbarui')
          ->assertJsonPath('data.source_label', 'Rencana kerja institusi yang diperbarui');

        $this->getJson("/api/v1/quality-improvements/{$id}")
            ->assertOk()
            ->assertJsonPath('data.progress_updates.0.progress_percent', 25)
            ->assertJsonPath('data.progress_updates.0.notes', 'Progres awal sudah dicatat.');
    }


    public function test_manager_can_upload_download_and_delete_program_evidence(): void
    {
        Storage::fake('local');
        config(['google_drive.enabled' => false]);

        $institution = Institution::create(['name' => 'STEBIA', 'institution_code' => 'PM-EV']);
        $manager = $this->userWithPermissions(['quality-improvement.view', 'quality-improvement.manage'], 'Admin SPMI');
        $created = $this->actingAs($manager)->postJson('/api/v1/quality-improvements', [
            'institution_id' => $institution->id,
            'code' => 'PM-EVIDENCE-001',
            'title' => 'Program dengan bukti',
            'problem_statement' => 'Dokumen pendukung perlu disimpan.',
            'improvement_plan' => 'Mengunggah dokumen pendukung.',
            'source_type' => 'institutional_initiative',
        ])->assertCreated();

        $id = $created->json('data.id');
        $upload = $this->post("/api/v1/quality-improvements/{$id}/evidences", [
            'file' => UploadedFile::fake()->create('laporan.pdf', 12, 'application/pdf'),
            'description' => 'Laporan pelaksanaan program',
        ], ['Accept' => 'application/json'])->assertCreated();

        $evidenceId = $upload->json('data.id');
        $this->getJson("/api/v1/quality-improvements/{$id}")
            ->assertOk()
            ->assertJsonPath('data.evidences.0.original_name', 'laporan.pdf');

        $evidence = QualityImprovementEvidence::findOrFail($evidenceId);
        Storage::disk('local')->assertExists($evidence->file_path);

        $this->get("/api/v1/quality-improvements/{$id}/evidences/{$evidenceId}/download")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->deleteJson("/api/v1/quality-improvements/{$id}/evidences/{$evidenceId}")
            ->assertOk();
        Storage::disk('local')->assertMissing($evidence->file_path);
    }

    public function test_evaluated_program_cannot_be_updated(): void
    {
        $institution = Institution::create(['name' => 'STEBIA', 'institution_code' => 'PM-06']);
        $manager = $this->userWithPermissions(['quality-improvement.view', 'quality-improvement.manage'], 'Admin SPMI');
        $created = $this->actingAs($manager)->postJson('/api/v1/quality-improvements', [
            'institution_id' => $institution->id,
            'code' => 'PM-2026-006',
            'title' => 'Program selesai',
            'problem_statement' => 'Masalah awal.',
            'improvement_plan' => 'Rencana awal.',
            'source_type' => 'institutional_initiative',
        ])->assertCreated();
        $id = $created->json('data.id');

        $this->patchJson("/api/v1/quality-improvements/{$id}/status", ['status' => 'approved'])->assertOk();
        $this->patchJson("/api/v1/quality-improvements/{$id}/status", [
            'status' => 'in_progress',
        ])->assertOk();
        $this->patchJson("/api/v1/quality-improvements/{$id}/status", [
            'status' => 'completed',
            'result_description' => 'Hasil sudah tercapai.',
        ])->assertOk();
        $reviewer = $this->userWithPermissions(['quality-improvement.view', 'quality-improvement.review'], 'Reviewer');
        $this->actingAs($reviewer)->postJson("/api/v1/quality-improvements/{$id}/evaluate", [
            'effectiveness_evaluation' => 'Efektif.',
            'target_achieved' => true,
        ])->assertOk();

        $this->actingAs($manager)->putJson("/api/v1/quality-improvements/{$id}", [
            'institution_id' => $institution->id,
            'code' => 'PM-2026-006',
            'title' => 'Tidak boleh diubah',
            'problem_statement' => 'Perubahan.',
            'improvement_plan' => 'Perubahan.',
            'source_type' => 'institutional_initiative',
        ])->assertUnprocessable();
    }

    public function test_quality_improvement_report_can_filter_by_program_year_and_status(): void
    {
        $institution = Institution::create(['name' => 'STEBIA', 'institution_code' => 'PM-REPORT-FILTER']);
        $manager = $this->userWithPermissions(['quality-improvement.view', 'quality-improvement.manage'], 'Admin SPMI');

        $this->actingAs($manager)->postJson('/api/v1/quality-improvements', [
            'institution_id' => $institution->id, 'code' => 'PM-FILTER-2025',
            'title' => 'Program tahun 2025', 'problem_statement' => 'Masalah tahun 2025.',
            'improvement_plan' => 'Rencana tahun 2025.', 'source_type' => 'institutional_initiative',
            'start_date' => '2025-03-01',
        ])->assertCreated();

        $currentProgram = $this->postJson('/api/v1/quality-improvements', [
            'institution_id' => $institution->id, 'code' => 'PM-FILTER-2026',
            'title' => 'Program tahun 2026', 'problem_statement' => 'Masalah tahun 2026.',
            'improvement_plan' => 'Rencana tahun 2026.', 'source_type' => 'institutional_initiative',
            'start_date' => '2026-02-01',
        ])->assertCreated();
        $currentId = $currentProgram->json('data.id');
        $this->patchJson("/api/v1/quality-improvements/{$currentId}/status", ['status' => 'approved'])->assertOk();
        $this->patchJson("/api/v1/quality-improvements/{$currentId}/status", ['status' => 'in_progress'])->assertOk();

        $this->getJson('/api/v1/quality-improvements/report?year=2026&status=in_progress')
            ->assertOk()
            ->assertJsonPath('summary.total', 1)
            ->assertJsonPath('summary.in_progress', 1)
            ->assertJsonPath('programs.0.code', 'PM-FILTER-2026')
            ->assertJsonPath('programs.0.program_year', 2026)
            ->assertJsonPath('available_years.0', 2026)
            ->assertJsonPath('available_years.1', 2025);
    }

    public function test_quality_improvement_report_can_be_exported_to_excel_with_active_filters(): void
    {
        $institution = Institution::create(['name' => 'STEBIA', 'institution_code' => 'PM-REPORT-EXCEL']);
        $manager = $this->userWithPermissions(['quality-improvement.view', 'quality-improvement.manage'], 'Admin SPMI');

        $created = $this->actingAs($manager)->postJson('/api/v1/quality-improvements', [
            'institution_id' => $institution->id,
            'code' => 'PM-EXCEL-2026-001',
            'title' => 'Program untuk ekspor Excel',
            'problem_statement' => 'Data laporan perlu dapat diolah.',
            'improvement_plan' => 'Menyediakan ekspor Excel.',
            'source_type' => 'institutional_initiative',
            'start_date' => '2026-04-01',
        ])->assertCreated();

        $this->patchJson('/api/v1/quality-improvements/' . $created->json('data.id') . '/status', [
            'status' => 'approved',
        ])->assertOk();

        $response = $this->get('/api/v1/quality-improvements/report/export?year=2026&status=approved', [
            'Accept' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);

        $response->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('content-type')
        );
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('PK', $response->streamedContent());

        $temporaryFile = tempnam(sys_get_temp_dir(), 'simutu-report-');
        file_put_contents($temporaryFile, $response->streamedContent());
        try {
            $workbook = (new XlsxReader())->load($temporaryFile);
            $sheet = $workbook->getActiveSheet();
            $this->assertSame(0, $sheet->getCell('B6')->getValue(), 'Zero status totals must be exported as numeric zero.');
            $this->assertSame(0, $sheet->getCell('L6')->getValue(), 'Zero evidence totals must be exported as numeric zero.');
            $this->assertSame(0, $sheet->getCell('K9')->getValue(), 'Programs without evidence must show zero in the detail table.');
            $workbook->disconnectWorksheets();
        } finally {
            @unlink($temporaryFile);
        }
    }

    public function test_veltrix_dark_can_be_saved_as_the_global_theme(): void
    {
        $admin = $this->userWithPermissions(['users.manage'], 'Super Admin');

        $this->actingAs($admin)->putJson('/api/v1/appearance', ['theme' => 'veltrix-dark'])
            ->assertOk()
            ->assertJsonPath('theme', 'veltrix-dark');

        $this->getJson('/api/v1/appearance')
            ->assertOk()
            ->assertJsonPath('theme', 'veltrix-dark');
    }

    public function test_quality_improvement_report_summarizes_status_and_progress(): void
    {
        $institution = Institution::create(['name' => 'STEBIA', 'institution_code' => 'PM-REPORT']);
        $manager = $this->userWithPermissions(['quality-improvement.view', 'quality-improvement.manage'], 'Admin SPMI');
        $created = $this->actingAs($manager)->postJson('/api/v1/quality-improvements', [
            'institution_id' => $institution->id, 'code' => 'PM-REPORT-001',
            'title' => 'Program laporan mutu', 'problem_statement' => 'Monitoring perlu direkap.',
            'improvement_plan' => 'Membuat laporan berkala.', 'source_type' => 'institutional_initiative',
            'due_date' => now()->addDays(10)->toDateString(),
        ])->assertCreated();
        $id = $created->json('data.id');
        $this->patchJson("/api/v1/quality-improvements/{$id}/status", ['status' => 'approved'])->assertOk();
        $this->patchJson("/api/v1/quality-improvements/{$id}/status", ['status' => 'in_progress'])->assertOk();
        $this->postJson("/api/v1/quality-improvements/{$id}/progress", [
            'progress_date' => now()->toDateString(), 'progress_percent' => 45,
            'notes' => 'Pelaksanaan program sudah berjalan.',
        ])->assertCreated();
        $this->getJson('/api/v1/quality-improvements/report')->assertOk()
            ->assertJsonPath('summary.total', 1)->assertJsonPath('summary.in_progress', 1)
            ->assertJsonPath('summary.average_progress', 45)->assertJsonPath('programs.0.progress_percent', 45)
            ->assertJsonPath('programs.0.is_overdue', false);
    }


}
