<div class="space-y-6">
    <section class="grid grid-cols-2 gap-3 xl:grid-cols-5">
        <x-admin.stat-card label="Mapel Aktif" :value="number_format($stats['total'])" />
        <x-admin.stat-card label="Total JP" :value="number_format($stats['weekly_hours'])" tone="emerald" />
        <x-admin.stat-card label="Jadwal" :value="number_format($stats['schedules'])" tone="blue" />
        <x-admin.stat-card label="Instansi" :value="number_format($stats['institutions'])" />
        <x-admin.stat-card label="Tingkat" :value="number_format($stats['grade_levels'])" tone="amber" />
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-4 border-b border-slate-200 px-6 py-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Filter Mata Pelajaran</h3>
                <p class="mt-1 text-sm text-slate-500">Pilih instansi, tingkat, atau jurusan untuk mempersempit daftar mata pelajaran.</p>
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
                <label for="academic-subject-institution" class="mb-2 block text-sm font-medium text-slate-700">Instansi</label>
                <select id="academic-subject-institution" wire:model.live="institutionFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua instansi</option>
                    @foreach ($institutions as $institution)
                        <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="academic-subject-grade" class="mb-2 block text-sm font-medium text-slate-700">Tingkat</label>
                <select id="academic-subject-grade" wire:model.live="gradeLevelFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua tingkat</option>
                    @foreach ($gradeLevels as $gradeLevel)
                        <option value="{{ $gradeLevel->id }}">{{ $gradeLevel->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="academic-subject-major" class="mb-2 block text-sm font-medium text-slate-700">Jurusan</label>
                <select id="academic-subject-major" wire:model.live="majorFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua jurusan</option>
                    @foreach ($majors as $major)
                        <option value="{{ $major->id }}">{{ $major->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <h3 class="text-lg font-semibold text-slate-900">Daftar Mata Pelajaran</h3>
            <p class="mt-1 text-sm text-slate-500">Master mapel ini dipakai sebagai referensi jadwal dan presensi guru mapel.</p>
        </div>

        <div wire:loading.remove wire:target="institutionFilter,gradeLevelFilter,majorFilter,resetFilters">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Mata Pelajaran</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Instansi</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Tingkat</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Jurusan</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">JP</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Jadwal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($subjectRows as $subject)
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-slate-900">{{ $subject->name }}</div>
                                    <div class="mt-1 text-xs text-slate-500">{{ $subject->code }}</div>
                                </td>
                                <td class="px-6 py-4 text-slate-600">{{ $subject->institution?->name ?? 'Semua instansi' }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $subject->gradeLevel?->name ?? 'Semua tingkat' }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $subject->major?->name ?? 'Semua jurusan' }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ number_format($subject->weekly_hours) }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ number_format($subject->schedules_count) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada mata pelajaran untuk filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="p-6" wire:loading.block wire:target="institutionFilter,gradeLevelFilter,majorFilter,resetFilters">
            <x-admin.table-skeleton rows="5" columns="6" />
        </div>
    </section>
</div>
