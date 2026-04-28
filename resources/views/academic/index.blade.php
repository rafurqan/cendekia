<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-900">Ringkasan Akademik</h2>
                <p class="mt-1 text-sm text-slate-500">Pantau kelas, mata pelajaran, dan presensi sebagai fondasi operasional akademik.</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('academic.classes.index', ['tab' => 'instances']) }}" class="inline-flex w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                    Kelas
                </a>
                <a href="{{ route('academic.subjects.index') }}" class="inline-flex w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                    Mata Pelajaran
                </a>
                <a href="{{ route('academic.schedules.index') }}" class="inline-flex w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                    Jadwal Pelajaran
                </a>
                @can(\App\Enums\PermissionName::AcademicManage->value)
                    <a href="{{ route('academic.attendances.entry') }}" class="inline-flex w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                        Input Presensi
                    </a>
                @endcan
                <a href="{{ route('academic.attendances.students') }}" class="inline-flex w-fit items-center justify-center rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800">
                    Rekap Presensi
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <livewire:academic.overview />
        </div>
    </div>
</x-app-layout>
