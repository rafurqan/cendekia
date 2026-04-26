<div class="space-y-6">
    <section class="grid grid-cols-2 gap-3 xl:grid-cols-5">
        <x-admin.stat-card label="Slot Jadwal" :value="number_format($stats['total'])" />
        <x-admin.stat-card label="Kelas" :value="number_format($stats['classrooms'])" tone="emerald" />
        <x-admin.stat-card label="Guru" :value="number_format($stats['teachers'])" tone="blue" />
        <x-admin.stat-card label="Hari Aktif" :value="number_format($stats['days'])" />
        <x-admin.stat-card label="Beban Mingguan" :value="number_format($stats['weekly_minutes']).' menit'" tone="amber" />
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-4 border-b border-slate-200 px-6 py-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Filter Jadwal</h3>
                <p class="mt-1 text-sm text-slate-500">Pilih konteks jadwal agar data yang dibaca sesuai kelas atau guru yang sedang dicari.</p>
            </div>

            <button
                type="button"
                wire:click="resetFilters"
                class="inline-flex w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900"
            >
                Reset Filter
            </button>
        </div>

        <div class="grid gap-4 p-6 lg:grid-cols-5">
            <div>
                <label for="academic-schedule-institution" class="mb-2 block text-sm font-medium text-slate-700">Instansi</label>
                <select id="academic-schedule-institution" wire:model.live="institutionFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua instansi</option>
                    @foreach ($institutions as $institution)
                        <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="academic-schedule-year" class="mb-2 block text-sm font-medium text-slate-700">Tahun Ajaran</label>
                <select id="academic-schedule-year" wire:model.live="academicYearFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua tahun ajaran</option>
                    @foreach ($academicYears as $academicYear)
                        <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="academic-schedule-classroom" class="mb-2 block text-sm font-medium text-slate-700">Kelas</label>
                <select id="academic-schedule-classroom" wire:model.live="classroomFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua kelas</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="academic-schedule-teacher" class="mb-2 block text-sm font-medium text-slate-700">Guru</label>
                <select id="academic-schedule-teacher" wire:model.live="teacherFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua guru</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}">{{ $teacher->full_name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="academic-schedule-day" class="mb-2 block text-sm font-medium text-slate-700">Hari</label>
                <select id="academic-schedule-day" wire:model.live="dayFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua hari</option>
                    @foreach ($dayOptions as $dayValue => $dayLabel)
                        <option value="{{ $dayValue }}">{{ $dayLabel }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <h3 class="text-lg font-semibold text-slate-900">Daftar Jadwal Mingguan</h3>
            <p class="mt-1 text-sm text-slate-500">Urutan ditampilkan dari hari, jam mulai, lalu prioritas jadwal.</p>
        </div>

        <div wire:loading.remove wire:target="institutionFilter,academicYearFilter,classroomFilter,teacherFilter,dayFilter,resetFilters">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Hari</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Waktu</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Kelas</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Mata Pelajaran</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Guru</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Ruang</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Instansi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($scheduleRows as $schedule)
                            <tr>
                                <td class="px-6 py-4 font-semibold text-slate-900">{{ $schedule->day_of_week->label() }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $schedule->timeRange() }}</td>
                                <td class="px-6 py-4">
                                    <div class="font-medium text-slate-900">{{ $schedule->classroom?->name ?? '-' }}</div>
                                    <div class="mt-1 text-xs text-slate-500">{{ $schedule->classroom?->gradeLevel?->name ?? '-' }} · {{ $schedule->academicYear?->name ?? '-' }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-medium text-slate-900">{{ $schedule->subject?->name ?? '-' }}</div>
                                    <div class="mt-1 text-xs text-slate-500">{{ $schedule->subject?->code ?? '-' }}</div>
                                </td>
                                <td class="px-6 py-4 text-slate-600">{{ $schedule->teacher?->full_name ?? 'Belum ditentukan' }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $schedule->room ?? '-' }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $schedule->institution?->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada jadwal untuk filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="p-6" wire:loading.block wire:target="institutionFilter,academicYearFilter,classroomFilter,teacherFilter,dayFilter,resetFilters">
            <x-admin.table-skeleton rows="5" columns="7" />
        </div>
    </section>
</div>
