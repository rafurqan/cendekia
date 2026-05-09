<?php

namespace Tests\Feature\Api;

use App\Enums\Gender;
use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\ApiRefreshToken;
use App\Models\StaffInstitution;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\MemberCardService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->seed(StaffMasterDataSeeder::class);

        $this->user = User::factory()->create();
        $this->user->syncRoles([RoleName::Admin->value]);
    }

    public function test_api_login_returns_access_and_refresh_tokens(): void
    {
        $response = $this->login();

        $response
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'user' => ['id', 'name', 'email', 'status', 'roles', 'permissions'],
                    'access_token',
                    'refresh_token',
                    'token_type',
                    'access_token_expires_in',
                    'refresh_token_expires_in',
                ],
            ])
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', $this->user->email);
    }

    public function test_student_can_login_to_mobile_api_with_card_number_and_pin(): void
    {
        [$student, $user] = $this->createStudentMobileAccount('STU-MOBILE-001', '123456');

        $this->postJson('/api/v1/auth/card-login', [
            'role' => RoleName::Student->value,
            'card_number' => 'STU-MOBILE-001',
            'pin' => '123456',
            'device_name' => 'Android Siswa',
        ])
            ->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.roles.0', RoleName::Student->value)
            ->assertJsonPath('data.user.name', $student->full_name);
    }

    public function test_teacher_can_login_to_mobile_api_with_card_number_and_pin(): void
    {
        [$teacher, $user] = $this->createTeacherMobileAccount('TCH-MOBILE-001', '654321');

        $this->postJson('/api/v1/auth/card-login', [
            'role' => RoleName::Teacher->value,
            'card_number' => 'TCH-MOBILE-001',
            'pin' => '654321',
            'device_name' => 'Android Guru',
        ])
            ->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.roles.0', RoleName::Teacher->value)
            ->assertJsonPath('data.user.name', $teacher->full_name);
    }

    public function test_mobile_card_login_rejects_wrong_pin_and_role_mismatch(): void
    {
        $this->createTeacherMobileAccount('TCH-MOBILE-ROLE', '654321');

        $this->postJson('/api/v1/auth/card-login', [
            'role' => RoleName::Teacher->value,
            'card_number' => 'TCH-MOBILE-ROLE',
            'pin' => '000000',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Kredensial kartu tidak valid.');

        $this->postJson('/api/v1/auth/card-login', [
            'role' => RoleName::Student->value,
            'card_number' => 'TCH-MOBILE-ROLE',
            'pin' => '654321',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Kredensial kartu tidak valid.');
    }

    public function test_mobile_card_login_is_rate_limited_by_card_number_and_ip(): void
    {
        $firstCard = 'STU-MOBILE-RATE-A';
        $secondCard = 'STU-MOBILE-RATE-B';

        RateLimiter::clear('card:'.strtolower($firstCard).'|127.0.0.1');
        RateLimiter::clear('card:'.strtolower($secondCard).'|127.0.0.1');

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/v1/auth/card-login', [
                'role' => RoleName::Student->value,
                'card_number' => $firstCard,
                'pin' => '123456',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/card-login', [
            'role' => RoleName::Student->value,
            'card_number' => $firstCard,
            'pin' => '123456',
        ])->assertTooManyRequests();

        $this->postJson('/api/v1/auth/card-login', [
            'role' => RoleName::Student->value,
            'card_number' => $secondCard,
            'pin' => '123456',
        ])->assertUnauthorized();

        RateLimiter::clear('card:'.strtolower($firstCard).'|127.0.0.1');
        RateLimiter::clear('card:'.strtolower($secondCard).'|127.0.0.1');
    }

    public function test_mobile_card_login_rejects_inactive_profile(): void
    {
        [$student] = $this->createStudentMobileAccount('STU-MOBILE-INACTIVE', '123456');
        $student->update(['status' => UserStatus::Inactive->value]);

        $this->postJson('/api/v1/auth/card-login', [
            'role' => RoleName::Student->value,
            'card_number' => 'STU-MOBILE-INACTIVE',
            'pin' => '123456',
        ])
            ->assertForbidden()
            ->assertJsonPath('message', 'Akun Anda tidak aktif. Silakan hubungi administrator.');
    }

    public function test_updating_mobile_card_pin_revokes_existing_api_tokens(): void
    {
        [$student] = $this->createStudentMobileAccount('STU-MOBILE-ROTATE', '123456');

        $loginResponse = $this->postJson('/api/v1/auth/card-login', [
            'role' => RoleName::Student->value,
            'card_number' => 'STU-MOBILE-ROTATE',
            'pin' => '123456',
            'device_name' => 'Android Siswa',
        ])->assertOk();

        $accessToken = $loginResponse->json('data.access_token');
        $refreshToken = $loginResponse->json('data.refresh_token');

        app(MemberCardService::class)->sync($student, 'STU-MOBILE-ROTATE', null, '654321');

        $this->withToken($accessToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->postJson('/api/v1/auth/refresh', [
            'refresh_token' => $refreshToken,
        ])->assertUnauthorized();

        $this->postJson('/api/v1/auth/card-login', [
            'role' => RoleName::Student->value,
            'card_number' => 'STU-MOBILE-ROTATE',
            'pin' => '123456',
        ])->assertUnauthorized();

        $this->postJson('/api/v1/auth/card-login', [
            'role' => RoleName::Student->value,
            'card_number' => 'STU-MOBILE-ROTATE',
            'pin' => '654321',
        ])->assertOk();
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

    public function test_api_validation_errors_use_consistent_envelope(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Validasi gagal.')
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_api_me_returns_authenticated_user_profile(): void
    {
        $loginResponse = $this->login();
        $accessToken = $loginResponse->json('data.access_token');

        $this->withToken($accessToken)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', $this->user->email)
            ->assertJsonPath('data.user.roles.0', RoleName::Admin->value);
    }

    public function test_expired_access_token_is_rejected(): void
    {
        $loginResponse = $this->login();
        $accessToken = $loginResponse->json('data.access_token');

        $this->travel(config('cendekia.auth.access_token_ttl_minutes', 120) + 1)->minutes();

        $this->withToken($accessToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Sesi login tidak valid atau sudah kedaluwarsa.');
    }

    public function test_refresh_token_rotates_tokens(): void
    {
        $loginResponse = $this->login();

        $oldAccessToken = $loginResponse->json('data.access_token');
        $oldRefreshToken = $loginResponse->json('data.refresh_token');

        $refreshResponse = $this->postJson('/api/v1/auth/refresh', [
            'refresh_token' => $oldRefreshToken,
        ]);

        $refreshResponse
            ->assertOk();

        $this->assertNotSame($oldAccessToken, $refreshResponse->json('data.access_token'));
        $this->assertNotSame($oldRefreshToken, $refreshResponse->json('data.refresh_token'));

        $this->postJson('/api/v1/auth/refresh', [
            'refresh_token' => $oldRefreshToken,
        ])->assertUnauthorized();
    }

    public function test_logout_revokes_access_and_refresh_tokens(): void
    {
        $loginResponse = $this->login();
        $accessToken = $loginResponse->json('data.access_token');
        $refreshToken = $loginResponse->json('data.refresh_token');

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

    /**
     * @return array{0: Student, 1: User}
     */
    protected function createStudentMobileAccount(string $cardNumber, string $pin): array
    {
        $student = Student::query()->create([
            'institution_id' => StaffInstitution::query()->firstOrFail()->id,
            'full_name' => 'Siswa Mobile',
            'email' => 'siswa.mobile@example.test',
            'phone' => '081200000101',
            'status' => UserStatus::Active->value,
            'nis' => 'SIS-MOBILE-001',
            'gender' => Gender::Female->value,
        ]);

        $student->memberCard()->create([
            'card_number' => $cardNumber,
            'pin_hash' => Hash::make($pin),
            'pin_changed_at' => now(),
        ]);

        $user = User::factory()->create([
            'name' => $student->full_name,
            'email' => $student->email,
            'status' => UserStatus::Active,
        ]);
        $user->profileable()->associate($student);
        $user->save();
        $user->syncRoles([RoleName::Student->value]);

        return [$student, $user];
    }

    /**
     * @return array{0: Teacher, 1: User}
     */
    protected function createTeacherMobileAccount(string $cardNumber, string $pin): array
    {
        $teacher = Teacher::query()->create([
            'institution_id' => StaffInstitution::query()->firstOrFail()->id,
            'full_name' => 'Guru Mobile',
            'email' => 'guru.mobile@example.test',
            'phone' => '081200000201',
            'status' => UserStatus::Active->value,
            'employee_number' => 'GRU-MOBILE-001',
            'gender' => Gender::Male->value,
        ]);

        $teacher->memberCard()->create([
            'card_number' => $cardNumber,
            'pin_hash' => Hash::make($pin),
            'pin_changed_at' => now(),
        ]);

        $user = User::factory()->create([
            'name' => $teacher->full_name,
            'email' => $teacher->email,
            'status' => UserStatus::Active,
        ]);
        $user->profileable()->associate($teacher);
        $user->save();
        $user->syncRoles([RoleName::Teacher->value]);

        return [$teacher, $user];
    }
}
