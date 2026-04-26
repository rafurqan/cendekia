<div class="space-y-6">
    <section class="grid grid-cols-2 gap-3 xl:grid-cols-5">
        <x-admin.stat-card label="Rapor" :value="number_format($stats['total'])" />
        <x-admin.stat-card label="Draf" :value="number_format($stats['draft'])" />
        <x-admin.stat-card label="Diperiksa" :value="number_format($stats['reviewed'])" tone="amber" />
        <x-admin.stat-card label="Terbit" :value="number_format($stats['published'])" tone="emerald" />
        <x-admin.stat-card label="Rata-rata" :value="number_format($stats['average_score'], 2)" tone="blue" />
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-4 border-b border-slate-200 px-6 py-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Filter Rapor</h3>
                <p class="mt-1 text-sm text-slate-500">Pilih tahun ajaran, kelas, semester, dan status rapor.</p>
            </div>

            <button type="button" wire:click="resetFilters" class="inline-flex w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                Reset Filter
            </button>
        </div>

        <div class="grid gap-4 p-6 lg:grid-cols-4">
            <div>
                <label for="report-year" class="mb-2 block text-sm font-medium text-slate-700">Tahun Ajaran</label>
                <select id="report-year" wire:model.live="academicYearFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua tahun ajaran</option>
                    @foreach ($academicYears as $academicYear)
                        <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="report-classroom" class="mb-2 block text-sm font-medium text-slate-700">Kelas</label>
                <select id="report-classroom" wire:model.live="classroomFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua kelas</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="report-term" class="mb-2 block text-sm font-medium text-slate-700">Semester</label>
                <select id="report-term" wire:model.live="termFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua semester</option>
                    @foreach ($termOptions as $term)
                        <option value="{{ $term }}">{{ $term }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="report-status" class="mb-2 block text-sm font-medium text-slate-700">Status</label>
                <select id="report-status" wire:model.live="statusFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua status</option>
                    @foreach ($statusOptions as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <h3 class="text-lg font-semibold text-slate-900">Daftar Rapor</h3>
            <p class="mt-1 text-sm text-slate-500">Ringkasan rapor siswa berdasarkan status penerbitan.</p>
        </div>

        <div wire:loading.remove wire:target="academicYearFilter,classroomFilter,termFilter,statusFilter,resetFilters">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Siswa</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Kelas</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Semester</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Rata-rata</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Presensi</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($reportRows as $report)
                            @php($attendance = $report->attendance_summary ?? [])
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-slate-900">{{ $report->student?->full_name ?? '-' }}</div>
                                    <div class="mt-1 text-xs text-slate-500">{{ $report->student?->nis ?? '-' }} · {{ $report->academicYear?->name ?? '-' }}</div>
                                </td>
                                <td class="px-6 py-4 text-slate-600">{{ $report->classroom?->name ?? '-' }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $report->term }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ number_format((float) $report->average_score, 2) }}</td>
                                <td class="px-6 py-4 text-slate-600">H {{ $attendance['present'] ?? 0 }} · T {{ $attendance['late'] ?? 0 }} · A {{ $attendance['absent'] ?? 0 }}</td>
                                <td class="px-6 py-4">
                                    <x-admin.status-badge :tone="$report->status->tone()">{{ $report->status->label() }}</x-admin.status-badge>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada rapor untuk filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="p-6" wire:loading.block wire:target="academicYearFilter,classroomFilter,termFilter,statusFilter,resetFilters">
            <x-admin.table-skeleton rows="5" columns="6" />
        </div>
    </section>
</div>
