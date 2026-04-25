<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-slate-900">
                    Pengaturan Web
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Kelola konfigurasi website PPDB per instansi, mulai dari profil publik hingga struktur formulir pendaftaran.
                </p>
            </div>

            <div class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-medium text-emerald-700">
                PPDB Admin
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <livewire:ppdb.web-settings />
        </div>
    </div>
</x-app-layout>
