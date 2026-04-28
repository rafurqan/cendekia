<div class="space-y-6">
    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Total staf</p>
            <p class="mt-3 text-3xl font-semibold text-slate-900">{{ number_format($stats['total']) }}</p>
            <p class="mt-2 text-sm text-slate-500">Seluruh data master staf yang sudah tercatat.</p>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-emerald-700">Aktif</p>
            <p class="mt-3 text-3xl font-semibold text-emerald-900">{{ number_format($stats['active']) }}</p>
            <p class="mt-2 text-sm text-emerald-700">Staf yang masih aktif bertugas.</p>
        </div>

        <div class="rounded-2xl border border-blue-200 bg-blue-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-blue-700">Akun tertaut</p>
            <p class="mt-3 text-3xl font-semibold text-blue-900">{{ number_format($stats['linked_users']) }}</p>
            <p class="mt-2 text-sm text-blue-700">Profil staf yang sudah terhubung ke akun login.</p>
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
                    <h3 class="text-lg font-semibold text-slate-900">Daftar Staf</h3>
                    <p class="mt-1 text-sm text-slate-500">Form create dan edit staf sekarang dibuka pada halaman terpisah agar daftar tetap fokus untuk pencarian, review, dan monitoring.</p>
                </div>

                @can(\App\Enums\PermissionName::StaffCreate->value)
                    <a
                        href="{{ route('staff.create') }}"
                        wire:navigate
                        class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800"
                    >
                        Tambah Staf
                    </a>
                @endcan
            </div>

            <x-admin.filter-toolbar>
                <x-slot:search>
                    <x-admin.search-input
                        id="staff-search"
                        label="Cari staf"
                        placeholder="Nama, email, NIK, no induk, kartu"
                        wire:model.live.debounce.300ms="search"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    />
                </x-slot:search>

                <x-slot:filters>
                    <div>
                        <label for="staff-status-filter" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Status</label>
                        <select
                            id="staff-status-filter"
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
                        <label for="staff-institution-filter" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Instansi</label>
                        <select
                            id="staff-institution-filter"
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
                        <label for="staff-type-filter" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Jenis staf</label>
                        <select
                            id="staff-type-filter"
                            wire:model.live="staffTypeFilter"
                            class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            wire:loading.attr="disabled"
                            wire:target="{{ $tableLoadingTargets }}"
                        >
                            <option value="">Semua jenis staf</option>
                            @foreach ($staffTypes as $staffType)
                                <option value="{{ $staffType->id }}">{{ $staffType->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </x-slot:filters>

                <x-slot:actions>
                    <div>
                        <label for="staff-per-page" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Per halaman</label>
                        <select
                            id="staff-per-page"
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
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Staf</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Instansi</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Jenis</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Akun</th>
                                <th class="px-6 py-3 text-right font-semibold text-slate-600">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($staffResult->items() as $staff)
                                <tr wire:key="staff-row-{{ $staff->id }}">
                                    <td class="px-6 py-4 align-top">
                                        <div class="font-medium text-slate-900">{{ $staff->full_name }}</div>
                                        <div class="mt-1 text-slate-500">{{ $staff->employee_number ?: 'No induk belum diisi' }}</div>
                                        @if ($staff->memberCard?->card_number)
                                            <div class="mt-2 text-xs text-slate-500">Kartu: {{ $staff->memberCard->card_number }}</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-slate-700">{{ $staff->institution?->name ?? 'Belum dipilih' }}</td>
                                    <td class="px-6 py-4 text-slate-700">{{ $staff->staffType?->name ?? 'Belum dipilih' }}</td>
                                    <td class="px-6 py-4">
                                        @php
                                            $statusStyles = match ($staff->status) {
                                                \App\Enums\UserStatus::Active->value => 'bg-emerald-100 text-emerald-800',
                                                \App\Enums\UserStatus::Inactive->value => 'bg-slate-200 text-slate-700',
                                                \App\Enums\UserStatus::Suspended->value => 'bg-rose-100 text-rose-700',
                                                default => 'bg-slate-100 text-slate-700',
                                            };
                                        @endphp

                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $statusStyles }}">
                                            {{ $statusOptions[$staff->status] ?? str($staff->status)->replace('_', ' ')->title() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-slate-600">
                                        {{ $staff->user?->email ?? 'Belum tertaut' }}
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        @can(\App\Enums\PermissionName::StaffUpdate->value)
                                            <x-admin.record-actions class="justify-end">
                                                <x-admin.record-action
                                                    icon="edit"
                                                    label="Edit"
                                                    :href="route('staff.edit', $staff)"
                                                    navigate
                                                    title="Edit staf"
                                                    aria-label="Edit staf {{ $staff->full_name }}"
                                                />
                                            </x-admin.record-actions>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center">
                                        <div class="mx-auto max-w-sm">
                                            <h4 class="text-base font-semibold text-slate-900">Belum ada data staf yang cocok</h4>
                                            <p class="mt-2 text-sm text-slate-500">Coba ubah filter pencarian atau tambahkan data staf baru untuk memulai.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-4 border-t border-slate-200 px-6 py-4 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                    <p>
                        Menampilkan {{ $staffResult->from() ?? 0 }}-{{ $staffResult->to() ?? 0 }}
                        dari {{ number_format($staffResult->total()) }} staf
                    </p>

                    {{ $staffResult->paginator()->links() }}
                </div>
            </div>

            <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                <x-admin.table-skeleton :rows="6" :columns="6" class="shadow-none" />
            </div>
        </div>
    </section>
</div>
