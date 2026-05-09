<div class="space-y-6">
    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Total siswa</p>
            <p class="mt-3 text-3xl font-semibold text-slate-900">{{ number_format($stats['total']) }}</p>
            <p class="mt-2 text-sm text-slate-500">Seluruh data master siswa yang sudah tercatat.</p>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-emerald-700">Aktif</p>
            <p class="mt-3 text-3xl font-semibold text-emerald-900">{{ number_format($stats['active']) }}</p>
            <p class="mt-2 text-sm text-emerald-700">Siswa yang masih aktif mengikuti kegiatan sekolah.</p>
        </div>

        <div class="rounded-2xl border border-blue-200 bg-blue-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-blue-700">Orang tua tertaut</p>
            <p class="mt-3 text-3xl font-semibold text-blue-900">{{ number_format($stats['guardian_assigned']) }}</p>
            <p class="mt-2 text-sm text-blue-700">Siswa yang sudah memiliki relasi data orang tua atau wali.</p>
        </div>

        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-amber-700">Kartu terpasang</p>
            <p class="mt-3 text-3xl font-semibold text-amber-900">{{ number_format($stats['card_assigned']) }}</p>
            <p class="mt-2 text-sm text-amber-700">Profil siswa yang sudah terhubung ke entitas kartu.</p>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Daftar Siswa</h3>
                    <p class="mt-1 text-sm text-slate-500">Form create dan edit siswa dibuka pada halaman terpisah agar daftar tetap fokus untuk pencarian, review, dan monitoring.</p>
                </div>

                @can(\App\Enums\PermissionName::StudentsCreate->value)
                    <a
                        href="{{ route('students.create') }}"
                        wire:navigate
                        class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800"
                    >
                        Tambah Siswa
                    </a>
                @endcan
            </div>

            <x-admin.excel-actions
                class="mt-5"
                title="Import/export data siswa"
                description="Import Excel memakai NIS sebagai kunci update, lalu mengaitkan siswa ke instansi, tahun ajaran, kelas, dan kartu bila kolomnya diisi."
                :template-href="route('students.excel.template')"
                :export-href="route('students.excel.export')"
                :import-action="route('students.excel.import')"
                input-id="students-excel-import"
                :can-import="auth()->user()?->can(\App\Enums\PermissionName::StudentsCreate->value) && auth()->user()?->can(\App\Enums\PermissionName::StudentsUpdate->value)"
            />

            <x-admin.filter-toolbar>
                <x-slot:search>
                    <x-admin.search-input
                        id="student-search"
                        label="Cari siswa"
                        placeholder="Nama, email, NIS, NISN, KIP, kartu"
                        wire:model.live.debounce.300ms="search"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    />
                </x-slot:search>

                <x-slot:filters>
                    <div>
                        <label for="student-status-filter" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Status</label>
                        <select
                            id="student-status-filter"
                            wire:model.live="statusFilter"
                            class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            wire:loading.attr="disabled"
                            wire:target="{{ $tableLoadingTargets }}"
                        >
                            <option value="">Semua status</option>
                            @foreach ($statusOptions as $statusValue => $statusLabel)
                                <option value="{{ $statusValue }}">{{ $statusLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="student-institution-filter" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Instansi</label>
                        <select
                            id="student-institution-filter"
                            wire:model.live="institutionFilter"
                            class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            wire:loading.attr="disabled"
                            wire:target="{{ $tableLoadingTargets }}"
                        >
                            <option value="">Semua instansi</option>
                            @foreach ($institutions as $institution)
                                <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="student-academic-year-filter" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Tahun ajaran</label>
                        <select
                            id="student-academic-year-filter"
                            wire:model.live="academicYearFilter"
                            class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            wire:loading.attr="disabled"
                            wire:target="{{ $tableLoadingTargets }}"
                        >
                            <option value="">Semua tahun ajaran</option>
                            @foreach ($academicYears as $academicYear)
                                <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="student-grade-level-filter" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Tingkat</label>
                        <select
                            id="student-grade-level-filter"
                            wire:model.live="gradeLevelFilter"
                            class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            wire:loading.attr="disabled"
                            wire:target="{{ $tableLoadingTargets }}"
                        >
                            <option value="">Semua tingkat</option>
                            @foreach ($gradeLevels as $gradeLevel)
                                <option value="{{ $gradeLevel->id }}">{{ $gradeLevel->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </x-slot:filters>

                <x-slot:actions>
                    <div>
                        <label for="student-per-page" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Per halaman</label>
                        <select
                            id="student-per-page"
                            wire:model.live="perPage"
                            class="block h-10 w-full rounded-xl border-slate-300 bg-white text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            wire:loading.attr="disabled"
                            wire:target="{{ $tableLoadingTargets }}"
                        >
                            @foreach ($perPageOptions as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Aksi</label>
                        <x-admin.filter-reset-button action="resetFilters" class="h-10 w-full sm:w-full" />
                    </div>
                </x-slot:actions>
            </x-admin.filter-toolbar>
        </div>

        <div class="relative">
            <div wire:loading.remove wire:target="{{ $tableLoadingTargets }}">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Siswa</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Akademik</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Tag</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Kartu</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                                <th class="px-6 py-3 text-right font-semibold text-slate-600">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($studentResult->items() as $student)
                                <tr wire:key="student-row-{{ $student->id }}">
                                    <td class="px-6 py-4 align-top">
                                        <div class="font-medium text-slate-900">{{ $student->full_name }}</div>
                                        <div class="mt-1 text-slate-500">{{ $student->nis ?: 'NIS belum diisi' }}</div>
                                        <div class="mt-1 text-xs text-slate-500">{{ $student->institution?->name ?? 'Instansi belum dipilih' }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-slate-700">
                                        <div>{{ $student->academicYear?->name ?? 'Tahun ajaran belum dipilih' }}</div>
                                        <div class="mt-1 text-xs text-slate-500">
                                            {{ $student->gradeLevel?->name ?? 'Tingkat belum dipilih' }}
                                            @if ($student->classroom?->name)
                                                · {{ $student->classroom->name }}
                                            @endif
                                            @if ($student->major?->name)
                                                · {{ $student->major->name }}
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap gap-2">
                                            @forelse ($student->tags as $tag)
                                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                                                    {{ $tag->name }}
                                                </span>
                                            @empty
                                                <span class="text-slate-400">Belum ada tag</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-slate-700">
                                        {{ $student->memberCard?->card_number ?? 'Belum tertaut' }}
                                    </td>
                                    <td class="px-6 py-4">
                                        @php
                                            $statusStyles = match ($student->status) {
                                                \App\Enums\UserStatus::Active->value => 'bg-emerald-100 text-emerald-800',
                                                \App\Enums\UserStatus::Inactive->value => 'bg-slate-200 text-slate-700',
                                                \App\Enums\UserStatus::Suspended->value => 'bg-rose-100 text-rose-700',
                                                default => 'bg-slate-100 text-slate-700',
                                            };
                                        @endphp

                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $statusStyles }}">
                                            {{ $statusOptions[$student->status] ?? str($student->status)->replace('_', ' ')->title() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        @can(\App\Enums\PermissionName::StudentsUpdate->value)
                                            <x-admin.record-actions class="justify-end">
                                                <x-admin.record-action
                                                    icon="edit"
                                                    label="Edit"
                                                    :href="route('students.edit', $student)"
                                                    navigate
                                                    title="Edit siswa"
                                                    aria-label="Edit siswa {{ $student->full_name }}"
                                                />
                                            </x-admin.record-actions>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center">
                                        <div class="mx-auto max-w-sm">
                                            <h4 class="text-base font-semibold text-slate-900">Belum ada data siswa yang cocok</h4>
                                            <p class="mt-2 text-sm text-slate-500">Coba ubah filter pencarian atau tambahkan data siswa baru untuk memulai.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-4 border-t border-slate-200 px-6 py-4 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                    <p>
                        Menampilkan {{ $studentResult->from() ?? 0 }}-{{ $studentResult->to() ?? 0 }}
                        dari {{ number_format($studentResult->total()) }} siswa
                    </p>

                    {{ $studentResult->paginator()->links() }}
                </div>
            </div>

            <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                <x-admin.table-skeleton :rows="6" :columns="6" class="shadow-none" />
            </div>
        </div>
    </section>
</div>
