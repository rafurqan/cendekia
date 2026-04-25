<?php

namespace App\Services;

use App\Contracts\PublishesTemporaryPasswordResetMessages;
use App\Events\ActivityOccurred;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PasswordResetService
{
    public function __construct(
        protected PublishesTemporaryPasswordResetMessages $publisher,
    ) {}

    public function resetToTemporaryPassword(string $email): void
    {
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            return;
        }

        $temporaryPassword = $this->generateTemporaryPassword();

        DB::transaction(function () use ($temporaryPassword, $user): void {
            $user->forceFill([
                'password' => $temporaryPassword,
                'must_change_password' => true,
                'remember_token' => Str::random(60),
            ])->save();

            $user->tokens()->delete();

            $user->apiRefreshTokens()
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => now(),
                ]);

            $this->publisher->publish($user, $temporaryPassword);

            event(new ActivityOccurred(
                eventName: 'auth.password_reset_requested',
                category: 'auth',
                description: 'Password pengguna direset menjadi password sementara.',
                subject: $user,
                changes: [
                    'must_change_password' => true,
                ],
                context: [
                    'guard' => 'web',
                    'delivery' => 'rabbitmq-email',
                ],
            ));
        });
    }

    protected function generateTemporaryPassword(int $length = 16): string
    {
        $lowercase = 'abcdefghjkmnpqrstuvwxyz';
        $uppercase = 'ABCDEFGHJKMNPQRSTUVWXYZ';
        $numbers = '23456789';
        $symbols = '!@#$%^&*()-_=+';
        $allCharacters = $lowercase.$uppercase.$numbers.$symbols;

        $password = [
            $this->randomCharacter($lowercase),
            $this->randomCharacter($uppercase),
            $this->randomCharacter($numbers),
            $this->randomCharacter($symbols),
        ];

        while (count($password) < max($length, 12)) {
            $password[] = $this->randomCharacter($allCharacters);
        }

        shuffle($password);

        return implode('', $password);
    }

    protected function randomCharacter(string $characters): string
    {
        return $characters[random_int(0, strlen($characters) - 1)];
    }
}
