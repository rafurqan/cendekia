<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Hapus Akun') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Gunakan opsi ini hanya jika akun memang perlu dihapus permanen. Pastikan data penting yang masih dibutuhkan sudah diamankan terlebih dahulu.') }}
        </p>
    </header>

    <x-admin.loading-button
        type="button"
        variant="danger"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >
        {{ __('Hapus Akun') }}
    </x-admin.loading-button>

    <x-modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable>
        <form wire:submit="deleteUser" class="relative space-y-6 p-6">
            <x-admin.loading-overlay target="deleteUser" message="Menghapus akun..." />

            <h2 class="text-lg font-medium text-gray-900">
                {{ __('Yakin ingin menghapus akun ini?') }}
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                {{ __('Aksi ini tidak bisa dibatalkan. Masukkan password saat ini untuk mengonfirmasi penghapusan akun secara permanen.') }}
            </p>

            <div>
                <x-input-label for="password" value="{{ __('Password Saat Ini') }}" class="sr-only" />

                <x-text-input
                    wire:model="password"
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4"
                    placeholder="{{ __('Password saat ini') }}"
                    wire:loading.attr="disabled"
                    wire:target="deleteUser"
                />

                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div class="flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')" wire:loading.attr="disabled" wire:target="deleteUser">
                    {{ __('Batal') }}
                </x-secondary-button>

                <x-admin.loading-button variant="danger" target="deleteUser" loading="Menghapus akun...">
                    {{ __('Hapus Akun') }}
                </x-admin.loading-button>
            </div>
        </form>
    </x-modal>
</section>
