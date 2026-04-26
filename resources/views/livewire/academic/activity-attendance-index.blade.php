<div class="space-y-6">
    <section class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.stat-card label="Kegiatan" :value="number_format($stats['events'])" />
        <x-admin.stat-card label="Peserta Tercatat" :value="number_format($stats['participants'])" tone="emerald" />
        <x-admin.stat-card label="Hadir" :value="number_format($stats['present'])" tone="blue" />
        <x-admin.stat-card label="Lokasi" :value="number_format($stats['locations'])" tone="amber" />
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-4 border-b border-slate-200 px-6 py-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Filter Presensi Kegiatan</h3>
                <p class="mt-1 text-sm text-slate-500">Pilih periode, instansi, dan tahun ajaran untuk membaca rekap kegiatan.</p>
            </div>

            <button type="button" wire:click="resetFilters" class="inline-flex w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                Reset Filter
            </button>
        </div>

        <div class="grid gap-4 p-6 lg:grid-cols-4">
            <div>
                <label for="activity-attendance-month" class="mb-2 block text-sm font-medium text-slate-700">Bulan</label>
                <select id="activity-attendance-month" wire:model.live="month" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    @foreach ($monthOptions as $monthValue => $monthLabel)
                        <option value="{{ $monthValue }}">{{ $monthLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="activity-attendance-year" class="mb-2 block text-sm font-medium text-slate-700">Tahun</label>
                <select id="activity-attendance-year" wire:model.live="year" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    @foreach ($yearOptions as $yearOption)
                        <option value="{{ $yearOption }}">{{ $yearOption }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="activity-attendance-institution" class="mb-2 block text-sm font-medium text-slate-700">Instansi</label>
                <select id="activity-attendance-institution" wire:model.live="institutionFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua instansi</option>
                    @foreach ($institutions as $institution)
                        <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="activity-attendance-academic-year" class="mb-2 block text-sm font-medium text-slate-700">Tahun Ajaran</label>
                <select id="activity-attendance-academic-year" wire:model.live="academicYearFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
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
            <h3 class="text-lg font-semibold text-slate-900">Rekap Kegiatan</h3>
            <p class="mt-1 text-sm text-slate-500">Jumlah hadir, izin, sakit, alfa, dan terlambat per kegiatan.</p>
        </div>

        <div wire:loading.remove wire:target="month,year,institutionFilter,academicYearFilter,resetFilters">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Kegiatan</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Tanggal</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Lokasi</th>
                            @foreach ($statusColumns as $status)
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">{{ $status->label() }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($eventRows as $row)
                            @php($event = $row['event'])
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-slate-900">{{ $event->title }}</div>
                                    <div class="mt-1 text-xs text-slate-500">{{ $event->institution?->name ?? '-' }} · {{ $event->audience ?? '-' }}</div>
                                </td>
                                <td class="px-6 py-4 text-slate-600">{{ $event->dateRange() }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $event->location ?? '-' }}</td>
                                @foreach ($statusColumns as $status)
                                    <td class="px-6 py-4 text-slate-600">{{ number_format($row['counts'][$status->value] ?? 0) }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 3 + count($statusColumns) }}" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada presensi kegiatan untuk filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="p-6" wire:loading.block wire:target="month,year,institutionFilter,academicYearFilter,resetFilters">
            <x-admin.table-skeleton rows="5" columns="8" />
        </div>
    </section>
</div>
