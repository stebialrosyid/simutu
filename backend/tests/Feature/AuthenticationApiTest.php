<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_and_receive_a_personal_access_token(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct-password',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'admin@example.test',
            'password' => 'correct-password',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Login berhasil.')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']]);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'simutu-web',
        ]);
    }

    public function test_login_rejects_an_incorrect_password(): void
    {
        User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct-password',
            'is_active' => true,
        ]);

        $this->postJson('/api/v1/login', [
            'email' => 'admin@example.test',
            'password' => 'wrong-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_rejects_an_inactive_account(): void
    {
        User::factory()->inactive()->create([
            'email' => 'inactive@example.test',
            'password' => 'correct-password',
        ]);

        $this->postJson('/api/v1/login', [
            'email' => 'inactive@example.test',
            'password' => 'correct-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_authenticated_user_can_access_profile_and_logout(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $token = $user->createToken('simutu-web')->plainTextToken;
        $headers = ['Authorization' => 'Bearer ' . $token];

        $this->withHeaders($headers)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);

        $this->withHeaders($headers)->postJson('/api/v1/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Anda berhasil keluar.');

        $this->withHeaders($headers)->getJson('/api/v1/me')->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_profile_endpoint_rejects_requests_without_a_token(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_inactive_user_cannot_use_an_existing_access_token(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $token = $user->createToken('simutu-web')->plainTextToken;
        $user->forceFill(['is_active' => false])->save();

        $this->withToken($token)->getJson('/api/v1/me')
            ->assertForbidden()
            ->assertJsonPath('message', 'Akun pengguna tidak aktif. Hubungi administrator SIMUTU.');
    }
}
