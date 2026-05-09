<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-900">Detail Kelas</h2>
                <p class="mt-1 text-sm text-slate-500">Siswa, wali kelas, pengampu, dan jadwal dalam satu konteks periode akademik.</p>
            </div>

            <a href="{{ route('academic.classes.index', ['tab' => 'instances']) }}" class="inline-flex w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                Kembali ke Kelas
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <livewire:academic.class-detail :classroom-id="$classroom->id" />
        </div>
    </div>
</x-app-layout>
