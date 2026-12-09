<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AppearanceApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_super_admin_can_apply_and_read_the_additional_satria_signature_theme(): void
    {
        $admin = User::where('email', 'admin@simutu.test')->firstOrFail();

        $this->actingAs($admin)
            ->putJson('/api/v1/appearance', ['theme' => 'satria-signature'])
            ->assertOk()
            ->assertJsonPath('theme', 'satria-signature');

        $this->assertSame(
            'satria-signature',
            DB::table('app_settings')->where('key', 'appearance.theme')->value('value')
        );

        $this->actingAs($admin)
            ->getJson('/api/v1/appearance')
            ->assertOk()
            ->assertJsonPath('theme', 'satria-signature');
    }

    public function test_all_existing_appearance_presets_remain_available(): void
    {
        $admin = User::where('email', 'admin@simutu.test')->firstOrFail();

        foreach (['forest', 'apex', 'veltrix-dark'] as $theme) {
            $this->actingAs($admin)
                ->putJson('/api/v1/appearance', ['theme' => $theme])
                ->assertOk()
                ->assertJsonPath('theme', $theme);

            $this->actingAs($admin)
                ->getJson('/api/v1/appearance')
                ->assertOk()
                ->assertJsonPath('theme', $theme);
        }
    }

    public function test_unknown_appearance_presets_are_rejected(): void
    {
        $admin = User::where('email', 'admin@simutu.test')->firstOrFail();

        $this->actingAs($admin)
            ->putJson('/api/v1/appearance', ['theme' => 'unknown-theme'])
            ->assertUnprocessable();
    }
}
