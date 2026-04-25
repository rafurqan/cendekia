<?php

use App\Services\PasswordResetService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $email = '';

    public function sendTemporaryPassword(): void
    {
        $validated = $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $throttleKey = Str::lower($validated['email']).'|'.request()->ip();
        $throttleSeconds = max(1, (int) config('auth.passwords.users.throttle', 60));

        if (RateLimiter::tooManyAttempts($throttleKey, 1)) {
            $this->addError('email', __('Silakan tunggu sebentar sebelum meminta password sementara baru lagi.'));

            return;
        }

        RateLimiter::hit($throttleKey, $throttleSeconds);

        app(PasswordResetService::class)->resetToTemporaryPassword($validated['email']);

        $this->reset('email');

        session()->flash('status', __('Jika email terdaftar, password sementara baru akan segera dikirim ke inbox Anda.'));
    }
}; ?>

<div>
    <div class="mb-4 space-y-2 text-sm text-gray-600">
        <p>{{ __('Lupa password? Masukkan email akun Anda, lalu sistem akan membuat password sementara baru dan mengirimkannya ke email tersebut.') }}</p>
        <p>{{ __('Password lama akan langsung diganti saat permintaan diproses, jadi gunakan password sementara dari email untuk login berikutnya.') }}</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form wire:submit="sendTemporaryPassword">
        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email Akun')" />
            <x-text-input wire:model="email" id="email" class="block mt-1 w-full" type="email" name="email" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-admin.loading-button target="sendTemporaryPassword" loading="Mengirim password sementara...">
                {{ __('Kirim Password Sementara') }}
            </x-admin.loading-button>
        </div>
    </form>
</div>
