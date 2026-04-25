<?php

namespace App\Livewire\Forms;

use App\Enums\UserStatus;
use App\Events\ActivityOccurred;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Form;

class LoginForm extends Form
{
    #[Validate('required|string|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    #[Validate('boolean')]
    public bool $remember = false;

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $user = User::query()->where('email', $this->email)->first();

        if (! Auth::attempt($this->only(['email', 'password']), $this->remember)) {
            RateLimiter::hit($this->throttleKey());

            event(new ActivityOccurred(
                eventName: 'auth.web_login_failed',
                category: 'auth',
                description: 'Percobaan login web gagal.',
                subject: $this->email,
                context: [
                    'email' => $this->email,
                ],
            ));

            throw ValidationException::withMessages([
                'form.email' => trans('auth.failed'),
            ]);
        }

        if ($user && $user->status !== UserStatus::Active) {
            Auth::logout();

            throw ValidationException::withMessages([
                'form.email' => __('Akun Anda tidak aktif. Silakan hubungi administrator.'),
            ]);
        }

        $authenticatedUser = Auth::user();

        if ($authenticatedUser instanceof User) {
            $authenticatedUser->forceFill([
                'last_login_at' => now(),
                'last_login_ip' => request()->ip(),
            ])->save();

            event(new ActivityOccurred(
                eventName: 'auth.web_login_succeeded',
                category: 'auth',
                description: 'Login web berhasil.',
                actor: $authenticatedUser,
                subject: $authenticatedUser,
                context: [
                    'guard' => 'web',
                ],
            ));
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'form.email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the authentication rate limiting throttle key.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email).'|'.request()->ip());
    }
}
