<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-900">Kelas</h2>
                <p class="mt-1 text-sm text-slate-500">Kelola master kelas per instansi dan baca kelas aktif per tahun ajaran dari struktur yang sama.</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('academic.index') }}" class="inline-flex w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                    Ringkasan
                </a>
                <a href="{{ route('academic.classes.index') }}" class="inline-flex w-fit items-center justify-center rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800">
                    Kelas
                </a>
                <a href="{{ route('academic.subjects.index') }}" class="inline-flex w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                    Mata Pelajaran
                </a>
                <a href="{{ route('academic.schedules.index') }}" class="inline-flex w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                    Jadwal Pelajaran
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <livewire:academic.class-index />
        </div>
    </div>
</x-app-layout>
