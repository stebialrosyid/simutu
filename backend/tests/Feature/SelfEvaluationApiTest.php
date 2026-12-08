<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Standard;
use App\Models\StandardIndicator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SelfEvaluationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_assess_and_submit_self_evaluation_with_evidence(): void
    {
        Storage::fake('local');

        $institution = Institution::create(['name' => 'Institut Evaluasi', 'institution_code' => 'EVAL-01']);
        $standard = Standard::create([
            'institution_id' => $institution->id,
            'code' => 'STD-ED-01',
            'title' => 'Standar Evaluasi',
            'status' => 'active',
        ]);
        $indicator = StandardIndicator::create([
            'standard_id' => $standard->id,
            'code' => 'IND-ED-01',
            'statement' => 'Indikator uji evaluasi diri',
        ]);

        $user = User::factory()->create();
        $role = Role::create(['name' => 'Auditee']);
        $manage = Permission::create(['name' => 'self-evaluation.manage']);
        $role->permissions()->attach($manage);
        $user->roles()->attach($role);
        DB::table('user_ami_scopes')->insert([
            'user_id' => $user->id,
            'auditee_type' => 'institution',
            'auditee_id' => $institution->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $created = $this->actingAs($user)->postJson('/api/v1/self-evaluations', [
            'institution_id' => $institution->id,
            'title' => 'Evaluasi Diri Uji',
            'period_start' => '2026-01-01',
            'period_end' => '2026-12-31',
        ])->assertCreated()->assertJsonPath('status', 'draft');

        $evaluationId = $created->json('id');

        $result = $this->postJson("/api/v1/self-evaluations/{$evaluationId}/results", [
            'standard_indicator_id' => $indicator->id,
            'achievement_status' => 'achieved',
            'score' => 90,
            'narrative' => 'Capaian indikator telah dibuktikan.',
        ])->assertCreated();

        $resultId = $result->json('id');

        $this->post("/api/v1/self-evaluations/{$evaluationId}/results/{$resultId}/evidences", [
            'file' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            'description' => 'Dokumen bukti indikator',
        ])->assertCreated();

        $this->postJson("/api/v1/self-evaluations/{$evaluationId}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', 'submitted');

        $reviewer = User::factory()->create();
        $reviewRole = Role::create(['name' => 'Reviewer']);
        $reviewPermission = Permission::create(['name' => 'self-evaluation.review']);
        $reviewRole->permissions()->attach($reviewPermission);
        $reviewer->roles()->attach($reviewRole);

        $this->actingAs($reviewer)->postJson("/api/v1/self-evaluations/{$evaluationId}/review", [
            'decision' => 'verified',
            'review_notes' => 'Evaluasi telah diperiksa.',
        ])->assertOk()->assertJsonPath('data.status', 'verified');
    }

    public function test_user_without_permission_cannot_create_self_evaluation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/v1/self-evaluations', [
            'institution_id' => 1,
            'title' => 'Evaluasi Diri Uji',
            'period_start' => '2026-01-01',
            'period_end' => '2026-12-31',
        ])->assertForbidden();
    }
}
