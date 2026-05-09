<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-slate-900">
                Jadwal Siswa
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Jadwal pelajaran berdasarkan penempatan kelas dan periode akademik aktif.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <livewire:students.schedule :student="$student ?? null" />
        </div>
    </div>
</x-app-layout>
