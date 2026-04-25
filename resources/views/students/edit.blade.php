<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-slate-900">
                    Edit Siswa
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Perbarui data master siswa tanpa mengganggu halaman daftar utama.
                </p>
            </div>

            <a
                href="{{ route('students.index') }}"
                wire:navigate
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-emerald-200 hover:text-emerald-700"
            >
                Kembali ke Daftar
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <livewire:students.form :student-id="$student->id" />
        </div>
    </div>
</x-app-layout>
