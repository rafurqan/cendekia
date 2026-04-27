<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-slate-900">
                    Tambah {{ $sectionConfig['label'] }}
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Halaman ini khusus untuk create data referensi baru pada kelompok {{ strtolower($sectionConfig['group']) }}. Setelah simpan, pengguna kembali ke daftar master data.
                </p>
            </div>

            <a
                href="{{ route('settings.master-data', ['section' => $sectionKey]) }}"
                wire:navigate
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-emerald-200 hover:text-emerald-700"
            >
                Kembali ke Master Data
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <livewire:settings.master-data-form :section="$sectionKey" />
        </div>
    </div>
</x-app-layout>
