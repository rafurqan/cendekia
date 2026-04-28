<div class="space-y-6">
    <section class="grid grid-cols-2 gap-3 xl:grid-cols-6">
        <x-admin.stat-card label="Tahun Ajaran" :value="$stats['academic_year']" />
        <x-admin.stat-card label="Kelas Aktif" :value="number_format($stats['classrooms'])" tone="emerald" />
        <x-admin.stat-card label="Siswa" :value="number_format($stats['students'])" tone="blue" />
        <x-admin.stat-card label="Mata Pelajaran" :value="number_format($stats['subjects'])" />
        <x-admin.stat-card label="Jadwal Mingguan" :value="number_format($stats['schedules'])" tone="blue" />
        <x-admin.stat-card label="Presensi Bulan Ini" :value="number_format($stats['attendances'])" tone="amber" />
    </section>

    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <a href="{{ route('academic.classes.index', ['tab' => 'instances']) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-200 hover:shadow">
            <div class="text-sm font-semibold text-slate-900">Kelas</div>
            <p class="mt-2 text-sm leading-6 text-slate-500">Buka daftar kelas aktif, jumlah siswa, dan keterkaitan jadwal.</p>
        </a>
        <a href="{{ route('academic.subjects.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-200 hover:shadow">
            <div class="text-sm font-semibold text-slate-900">Mata Pelajaran</div>
            <p class="mt-2 text-sm leading-6 text-slate-500">Baca master mapel, instansi, tingkat, jurusan, dan jam pelajaran.</p>
        </a>
        <a href="{{ route('academic.schedules.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-200 hover:shadow">
            <div class="text-sm font-semibold text-slate-900">Jadwal</div>
            <p class="mt-2 text-sm leading-6 text-slate-500">Lihat jadwal mingguan berdasarkan kelas, guru, hari, dan instansi.</p>
        </a>
        <a href="{{ route('academic.attendances.students') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-200 hover:shadow">
            <div class="text-sm font-semibold text-slate-900">Presensi</div>
            <p class="mt-2 text-sm leading-6 text-slate-500">Masuk ke rekap siswa, guru & staf, atau guru mata pelajaran.</p>
        </a>
    </section>

    <section class="grid gap-6 xl:grid-cols-[0.85fr_1.15fr]">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <h3 class="text-lg font-semibold text-slate-900">Status Presensi Bulan Ini</h3>
                <p class="mt-1 text-sm text-slate-500">Distribusi seluruh presensi yang sudah tercatat.</p>
            </div>

            <div class="space-y-3 p-6">
                @foreach ($attendanceStatusRows as $row)
                    <div class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3">
                        <x-admin.status-badge :tone="$row['tone']">{{ $row['label'] }}</x-admin.status-badge>
                        <span class="text-lg font-semibold text-slate-900">{{ number_format($row['count']) }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-slate-200 px-6 py-5 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Jadwal Pelajaran Terdekat</h3>
                    <p class="mt-1 text-sm text-slate-500">Cuplikan jadwal aktif untuk tahun ajaran yang sedang berjalan.</p>
                </div>
                <a href="{{ route('academic.schedules.index') }}" class="inline-flex w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                    Lihat Jadwal
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Hari</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Waktu</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Kelas</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Mapel</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Guru</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($scheduleRows as $schedule)
                            <tr>
                                <td class="px-6 py-4 font-semibold text-slate-900">{{ $schedule->day_of_week->label() }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $schedule->timeRange() }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $schedule->classroom?->name ?? '-' }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $schedule->subject?->name ?? '-' }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $schedule->teacher?->full_name ?? 'Belum ditentukan' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada jadwal aktif untuk tahun ajaran ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-200 px-6 py-5 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Rekap Guru Mapel Bulan Ini</h3>
                <p class="mt-1 text-sm text-slate-500">Cuplikan total sesi dan waktu mengajar pada bulan berjalan.</p>
            </div>
            <a href="{{ route('academic.attendances.subjects') }}" class="inline-flex w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                Lihat Rekap Guru Mapel
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Guru</th>
                        <th class="px-6 py-3 text-left font-semibold text-slate-600">No Kartu</th>
                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Sesi</th>
                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($teacherRows as $row)
                        <tr>
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-900">{{ $row['name'] }}</div>
                                <div class="mt-1 text-xs text-slate-500">{{ $row['institution'] }}</div>
                            </td>
                            <td class="px-6 py-4 text-slate-600">{{ $row['card_number'] }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ number_format($row['sessions']) }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ number_format($row['minutes']) }} menit</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada guru yang dapat direkap.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
