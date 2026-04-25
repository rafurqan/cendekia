<?php

namespace Tests\Feature\Api;

use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\ApiRefreshToken;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->user = User::factory()->create();
        $this->user->syncRoles([RoleName::Admin->value]);
    }

    public function test_api_login_returns_access_and_refresh_tokens(): void
    {
        $response = $this->login();

        $response
            ->assertOk()
            ->assertJsonStructure([
                'user' => ['id', 'name', 'email', 'status', 'roles', 'permissions'],
                'access_token',
                'refresh_token',
                'token_type',
                'access_token_expires_in',
                'refresh_token_expires_in',
            ])
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.email', $this->user->email);
    }

    public function test_inactive_user_can_not_login_via_api(): void
    {
        $this->user->update([
            'status' => UserStatus::Inactive,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => $this->user->email,
            'password' => 'password',
        ])
            ->assertForbidden()
            ->assertJsonPath('message', 'Akun Anda tidak aktif. Silakan hubungi administrator.');
    }

    public function test_api_me_returns_authenticated_user_profile(): void
    {
        $loginResponse = $this->login();
        $accessToken = $loginResponse->json('access_token');

        $this->withToken($accessToken)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', $this->user->email)
            ->assertJsonPath('user.roles.0', RoleName::Admin->value);
    }

    public function test_expired_access_token_is_rejected(): void
    {
        $loginResponse = $this->login();
        $accessToken = $loginResponse->json('access_token');

        $this->travel(config('cendekia.auth.access_token_ttl_minutes', 120) + 1)->minutes();

        $this->withToken($accessToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Sesi login tidak valid atau sudah kedaluwarsa.');
    }

    public function test_refresh_token_rotates_tokens(): void
    {
        $loginResponse = $this->login();

        $oldAccessToken = $loginResponse->json('access_token');
        $oldRefreshToken = $loginResponse->json('refresh_token');

        $refreshResponse = $this->postJson('/api/v1/auth/refresh', [
            'refresh_token' => $oldRefreshToken,
        ]);

        $refreshResponse
            ->assertOk()
            ->assertJsonMissing(['access_token' => $oldAccessToken])
            ->assertJsonMissing(['refresh_token' => $oldRefreshToken]);

        $this->postJson('/api/v1/auth/refresh', [
            'refresh_token' => $oldRefreshToken,
        ])->assertUnauthorized();
    }

    public function test_logout_revokes_access_and_refresh_tokens(): void
    {
        $loginResponse = $this->login();
        $accessToken = $loginResponse->json('access_token');
        $refreshToken = $loginResponse->json('refresh_token');

        $this->withToken($accessToken)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout berhasil.');

        $this->withToken($accessToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Sesi login tidak valid atau sudah kedaluwarsa.');

        $this->postJson('/api/v1/auth/refresh', [
            'refresh_token' => $refreshToken,
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Refresh token sudah kedaluwarsa atau tidak valid.');

        $this->assertSame(0, ApiRefreshToken::query()->whereNull('revoked_at')->count());
    }

    protected function login(): TestResponse
    {
        return $this->postJson('/api/v1/auth/login', [
            'email' => $this->user->email,
            'password' => 'password',
            'device_name' => 'Test Device',
        ]);
    }
}
