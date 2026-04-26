<div class="space-y-6">
    <section class="grid grid-cols-2 gap-3 xl:grid-cols-5">
        <x-admin.stat-card label="Tugas" :value="number_format($stats['total'])" />
        <x-admin.stat-card label="Dibagikan" :value="number_format($stats['assigned'])" tone="blue" />
        <x-admin.stat-card label="Diperiksa" :value="number_format($stats['reviewing'])" tone="amber" />
        <x-admin.stat-card label="Dinilai" :value="number_format($stats['graded'])" tone="emerald" />
        <x-admin.stat-card label="Pengumpulan" :value="number_format($stats['submissions'])" />
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-4 border-b border-slate-200 px-6 py-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Filter Tugas</h3>
                <p class="mt-1 text-sm text-slate-500">Pilih konteks kelas, mapel, dan status tugas.</p>
            </div>

            <button type="button" wire:click="resetFilters" class="inline-flex w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                Reset Filter
            </button>
        </div>

        <div class="grid gap-4 p-6 lg:grid-cols-5">
            <div>
                <label for="assignment-institution" class="mb-2 block text-sm font-medium text-slate-700">Instansi</label>
                <select id="assignment-institution" wire:model.live="institutionFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua instansi</option>
                    @foreach ($institutions as $institution)
                        <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="assignment-year" class="mb-2 block text-sm font-medium text-slate-700">Tahun Ajaran</label>
                <select id="assignment-year" wire:model.live="academicYearFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua tahun ajaran</option>
                    @foreach ($academicYears as $academicYear)
                        <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="assignment-classroom" class="mb-2 block text-sm font-medium text-slate-700">Kelas</label>
                <select id="assignment-classroom" wire:model.live="classroomFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua kelas</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="assignment-subject" class="mb-2 block text-sm font-medium text-slate-700">Mapel</label>
                <select id="assignment-subject" wire:model.live="subjectFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua mapel</option>
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="assignment-status" class="mb-2 block text-sm font-medium text-slate-700">Status</label>
                <select id="assignment-status" wire:model.live="statusFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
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
            <h3 class="text-lg font-semibold text-slate-900">Daftar Tugas</h3>
            <p class="mt-1 text-sm text-slate-500">Urutan tugas mengikuti tenggat terdekat.</p>
        </div>

        <div wire:loading.remove wire:target="institutionFilter,academicYearFilter,classroomFilter,subjectFilter,statusFilter,resetFilters">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Tugas</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Kelas</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Mapel</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Guru</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Tenggat</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Terkumpul</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($assignmentRows as $assignment)
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-slate-900">{{ $assignment->title }}</div>
                                    <div class="mt-1 text-xs text-slate-500">{{ $assignment->academicYear?->name ?? '-' }}</div>
                                </td>
                                <td class="px-6 py-4 text-slate-600">{{ $assignment->classroom?->name ?? '-' }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $assignment->subject?->name ?? '-' }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $assignment->teacher?->full_name ?? '-' }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $assignment->due_at?->translatedFormat('d M Y H:i') ?? '-' }}</td>
                                <td class="px-6 py-4">
                                    <x-admin.status-badge :tone="$assignment->status->tone()">{{ $assignment->status->label() }}</x-admin.status-badge>
                                </td>
                                <td class="px-6 py-4 text-slate-600">{{ number_format($assignment->submission_count) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada tugas untuk filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="p-6" wire:loading.block wire:target="institutionFilter,academicYearFilter,classroomFilter,subjectFilter,statusFilter,resetFilters">
            <x-admin.table-skeleton rows="5" columns="7" />
        </div>
    </section>
</div>
