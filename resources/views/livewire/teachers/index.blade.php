<div class="space-y-6">
    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Total guru</p>
            <p class="mt-3 text-3xl font-semibold text-slate-900">{{ number_format($stats['total']) }}</p>
            <p class="mt-2 text-sm text-slate-500">Seluruh data master guru yang sudah tercatat.</p>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-emerald-700">Aktif</p>
            <p class="mt-3 text-3xl font-semibold text-emerald-900">{{ number_format($stats['active']) }}</p>
            <p class="mt-2 text-sm text-emerald-700">Guru yang masih aktif bertugas.</p>
        </div>

        <div class="rounded-2xl border border-blue-200 bg-blue-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-blue-700">Akun tertaut</p>
            <p class="mt-3 text-3xl font-semibold text-blue-900">{{ number_format($stats['linked_users']) }}</p>
            <p class="mt-2 text-sm text-blue-700">Profil guru yang sudah terhubung ke akun login.</p>
        </div>

        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-amber-700">Kartu terpasang</p>
            <p class="mt-3 text-3xl font-semibold text-amber-900">{{ number_format($stats['card_assigned']) }}</p>
            <p class="mt-2 text-sm text-amber-700">Profil yang sudah memiliki nomor kartu.</p>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Daftar Guru</h3>
                    <p class="mt-1 text-sm text-slate-500">Form create dan edit guru dibuka pada halaman terpisah agar daftar tetap fokus untuk pencarian, review, dan monitoring.</p>
                </div>

                @can(\App\Enums\PermissionName::TeachersCreate->value)
                    <a
                        href="{{ route('teachers.create') }}"
                        wire:navigate
                        class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800"
                    >
                        Tambah Guru
                    </a>
                @endcan
            </div>

            <x-admin.excel-actions
                class="mt-5"
                title="Import/export data guru"
                description="Import Excel memakai nomor induk guru sebagai kunci update, lalu mengaitkan guru ke instansi, jenis guru, dan kartu bila kolomnya diisi."
                :template-href="route('teachers.excel.template')"
                :export-href="route('teachers.excel.export')"
                :import-action="route('teachers.excel.import')"
                input-id="teachers-excel-import"
                :can-import="auth()->user()?->can(\App\Enums\PermissionName::TeachersCreate->value) && auth()->user()?->can(\App\Enums\PermissionName::TeachersUpdate->value)"
            />

            <x-admin.filter-toolbar>
                <x-slot:search>
                    <x-admin.search-input
                        id="teacher-search"
                        label="Cari guru"
                        placeholder="Nama, email, NIK, no induk, kartu"
                        wire:model.live.debounce.300ms="search"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    />
                </x-slot:search>

                <x-slot:filters>
                    <div>
                        <label for="teacher-status-filter" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Status</label>
                        <select
                            id="teacher-status-filter"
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
                        <label for="teacher-institution-filter" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Instansi</label>
                        <select
                            id="teacher-institution-filter"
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
                        <label for="teacher-type-filter" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Jenis guru</label>
                        <select
                            id="teacher-type-filter"
                            wire:model.live="teacherTypeFilter"
                            class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            wire:loading.attr="disabled"
                            wire:target="{{ $tableLoadingTargets }}"
                        >
                            <option value="">Semua jenis guru</option>
                            @foreach ($teacherTypes as $teacherType)
                                <option value="{{ $teacherType->id }}">{{ $teacherType->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </x-slot:filters>

                <x-slot:actions>
                    <div>
                        <label for="teacher-per-page" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Per halaman</label>
                        <select
                            id="teacher-per-page"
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
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Guru</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Instansi</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Jenis</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Akun</th>
                                <th class="px-6 py-3 text-right font-semibold text-slate-600">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($teacherResult->items() as $teacher)
                                <tr wire:key="teacher-row-{{ $teacher->id }}">
                                    <td class="px-6 py-4 align-top">
                                        <div class="font-medium text-slate-900">{{ $teacher->full_name }}</div>
                                        <div class="mt-1 text-slate-500">{{ $teacher->employee_number ?: 'No induk belum diisi' }}</div>
                                        @if ($teacher->memberCard?->card_number)
                                            <div class="mt-2 text-xs text-slate-500">Kartu: {{ $teacher->memberCard->card_number }}</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-slate-700">{{ $teacher->institution?->name ?? 'Belum dipilih' }}</td>
                                    <td class="px-6 py-4 text-slate-700">{{ $teacher->teacherType?->name ?? 'Belum dipilih' }}</td>
                                    <td class="px-6 py-4">
                                        @php
                                            $statusStyles = match ($teacher->status) {
                                                \App\Enums\UserStatus::Active->value => 'bg-emerald-100 text-emerald-800',
                                                \App\Enums\UserStatus::Inactive->value => 'bg-slate-200 text-slate-700',
                                                \App\Enums\UserStatus::Suspended->value => 'bg-rose-100 text-rose-700',
                                                default => 'bg-slate-100 text-slate-700',
                                            };
                                        @endphp

                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $statusStyles }}">
                                            {{ $statusOptions[$teacher->status] ?? str($teacher->status)->replace('_', ' ')->title() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-slate-600">
                                        {{ $teacher->user?->email ?? 'Belum tertaut' }}
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        @can(\App\Enums\PermissionName::TeachersUpdate->value)
                                            <x-admin.record-actions class="justify-end">
                                                <x-admin.record-action
                                                    icon="edit"
                                                    label="Edit"
                                                    :href="route('teachers.edit', $teacher)"
                                                    navigate
                                                    title="Edit guru"
                                                    aria-label="Edit guru {{ $teacher->full_name }}"
                                                />
                                            </x-admin.record-actions>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center">
                                        <div class="mx-auto max-w-sm">
                                            <h4 class="text-base font-semibold text-slate-900">Belum ada data guru yang cocok</h4>
                                            <p class="mt-2 text-sm text-slate-500">Coba ubah filter pencarian atau tambahkan data guru baru untuk memulai.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-4 border-t border-slate-200 px-6 py-4 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                    <p>
                        Menampilkan {{ $teacherResult->from() ?? 0 }}-{{ $teacherResult->to() ?? 0 }}
                        dari {{ number_format($teacherResult->total()) }} guru
                    </p>

                    {{ $teacherResult->paginator()->links() }}
                </div>
            </div>

            <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                <x-admin.table-skeleton :rows="6" :columns="6" class="shadow-none" />
            </div>
        </div>
    </section>
</div>
