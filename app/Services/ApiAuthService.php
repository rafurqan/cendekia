<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Events\ActivityOccurred;
use App\Models\ApiRefreshToken;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class ApiAuthService
{
    /**
     * @return array<string, mixed>
     */
    public function login(string $email, string $password, string $deviceName, ?string $ipAddress, ?string $userAgent): array
    {
        $user = User::query()->where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            event(new ActivityOccurred(
                eventName: 'auth.api_login_failed',
                category: 'auth',
                description: 'Percobaan login API gagal.',
                subject: $email,
                context: [
                    'email' => $email,
                    'guard' => 'sanctum',
                ],
            ));

            throw new UnauthorizedHttpException('', __('Kredensial tidak valid.'));
        }

        $this->ensureUserIsActive($user);
        $this->cleanupExpiredTokens($user);
        $this->recordLoginMetadata($user, $ipAddress);

        event(new ActivityOccurred(
            eventName: 'auth.api_login_succeeded',
            category: 'auth',
            description: 'Login API berhasil.',
            actor: $user,
            subject: $user,
            context: [
                'guard' => 'sanctum',
                'device_name' => $deviceName,
            ],
        ));

        return $this->issueTokenPair($user, $deviceName, $ipAddress, $userAgent);
    }

    /**
     * @return array<string, mixed>
     */
    public function refresh(string $refreshToken, ?string $ipAddress, ?string $userAgent): array
    {
        $refreshTokenRecord = ApiRefreshToken::query()
            ->with('user.roles', 'user.permissions')
            ->where('token_hash', hash('sha256', $refreshToken))
            ->first();

        if (! $refreshTokenRecord || $refreshTokenRecord->revoked_at || $refreshTokenRecord->expires_at->isPast()) {
            throw new UnauthorizedHttpException('', __('Refresh token sudah kedaluwarsa atau tidak valid.'));
        }

        $user = $refreshTokenRecord->user;

        $this->ensureUserIsActive($user);
        $this->cleanupExpiredTokens($user);

        $refreshTokenRecord->update([
            'last_used_at' => now(),
            'revoked_at' => now(),
        ]);

        return $this->issueTokenPair($user, $refreshTokenRecord->device_name, $ipAddress, $userAgent);
    }

    public function logout(User $user): void
    {
        $user->tokens()->delete();

        $user->apiRefreshTokens()->whereNull('revoked_at')->update([
            'revoked_at' => now(),
        ]);

        event(new ActivityOccurred(
            eventName: 'auth.api_logout',
            category: 'auth',
            description: 'Logout API berhasil.',
            actor: $user,
            subject: $user,
            context: [
                'guard' => 'sanctum',
            ],
        ));
    }

    /**
     * @return array<string, mixed>
     */
    protected function issueTokenPair(User $user, string $deviceName, ?string $ipAddress, ?string $userAgent): array
    {
        $resolvedDeviceName = trim($deviceName) !== '' ? $deviceName : 'API Client';
        $accessTokenTtl = max(1, (int) config('cendekia.auth.access_token_ttl_minutes', 120));
        $refreshTokenTtl = max(1, (int) config('cendekia.auth.refresh_token_ttl_days', 30));

        $accessToken = $user->createToken(
            name: 'api:'.$resolvedDeviceName,
            abilities: ['api'],
            expiresAt: now()->addMinutes($accessTokenTtl),
        );

        $plainRefreshToken = Str::random(80);

        $user->apiRefreshTokens()->create([
            'token_hash' => hash('sha256', $plainRefreshToken),
            'device_name' => $resolvedDeviceName,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'last_used_at' => now(),
            'expires_at' => now()->addDays($refreshTokenTtl),
        ]);

        return [
            'user' => $user->fresh()->loadMissing('roles', 'permissions'),
            'access_token' => $accessToken->plainTextToken,
            'refresh_token' => $plainRefreshToken,
            'access_token_expires_in' => $accessTokenTtl * 60,
            'refresh_token_expires_in' => $refreshTokenTtl * 86400,
            'token_type' => 'Bearer',
        ];
    }

    protected function cleanupExpiredTokens(User $user): void
    {
        $user->tokens()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->delete();

        $user->apiRefreshTokens()
            ->where(function ($query): void {
                $query
                    ->whereNotNull('revoked_at')
                    ->orWhere('expires_at', '<=', now());
            })
            ->delete();
    }

    protected function ensureUserIsActive(User $user): void
    {
        if ($user->status === UserStatus::Active) {
            return;
        }

        throw new AccessDeniedHttpException(__('Akun Anda tidak aktif. Silakan hubungi administrator.'));
    }

    protected function recordLoginMetadata(User $user, ?string $ipAddress): void
    {
        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $ipAddress,
        ])->save();
    }
}
