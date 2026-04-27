<x-app-layout>
    <x-slot name="header">
        <div class="space-y-1">
            <h2 class="text-xl font-semibold leading-tight text-slate-900">
                {{ __('Profil Yayasan') }}
            </h2>
            <p class="text-sm text-slate-500">
                {{ __('Atur identitas dan informasi umum yayasan agar halaman `localhost:8000/` menampilkan profil yayasan dan daftar instansi di bawahnya.') }}
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <livewire:settings.foundation-profile-index />
        </div>
    </div>
</x-app-layout>
