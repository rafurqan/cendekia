<div class="space-y-6">
    <section class="grid grid-cols-2 gap-3 xl:grid-cols-5">
        <x-admin.stat-card label="Kelas Aktif" :value="number_format($stats['total'])" />
        <x-admin.stat-card label="Siswa" :value="number_format($stats['students'])" tone="emerald" />
        <x-admin.stat-card label="Jadwal" :value="number_format($stats['schedules'])" tone="blue" />
        <x-admin.stat-card label="Tingkat" :value="number_format($stats['grade_levels'])" />
        <x-admin.stat-card label="Jurusan" :value="number_format($stats['majors'])" tone="amber" />
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-4 border-b border-slate-200 px-6 py-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Filter Kelas</h3>
                <p class="mt-1 text-sm text-slate-500">Pilih tahun ajaran untuk membaca daftar kelas yang sedang aktif.</p>
            </div>

            <button
                type="button"
                wire:click="resetFilters"
                class="inline-flex w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900"
            >
                Reset Filter
            </button>
        </div>

        <div class="grid gap-4 p-6 lg:grid-cols-3">
            <div>
                <label for="academic-class-year" class="mb-2 block text-sm font-medium text-slate-700">Tahun Ajaran</label>
                <select id="academic-class-year" wire:model.live="academicYearFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua tahun ajaran</option>
                    @foreach ($academicYears as $academicYear)
                        <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <h3 class="text-lg font-semibold text-slate-900">Daftar Kelas</h3>
            <p class="mt-1 text-sm text-slate-500">Urutan kelas mengikuti prioritas master kelas lalu nama kelas.</p>
        </div>

        <div wire:loading.remove wire:target="academicYearFilter,resetFilters">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Kelas</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Tahun Ajaran</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Tingkat</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Jurusan</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Siswa</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Jadwal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($classroomRows as $classroom)
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-slate-900">{{ $classroom->name }}</div>
                                    <div class="mt-1 text-xs text-slate-500">{{ $classroom->code }}</div>
                                </td>
                                <td class="px-6 py-4 text-slate-600">{{ $classroom->academicYear?->name ?? '-' }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $classroom->gradeLevel?->name ?? '-' }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $classroom->major?->name ?? 'Umum' }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ number_format($classroom->students_count) }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ number_format($classroom->schedules_count) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada kelas untuk filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="p-6" wire:loading.block wire:target="academicYearFilter,resetFilters">
            <x-admin.table-skeleton rows="5" columns="6" />
        </div>
    </section>
</div>
