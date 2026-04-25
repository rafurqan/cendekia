<div class="space-y-6">
    @php
        $tableLoadingTargets = 'search,groupFilter,perPage,gotoPage,nextPage,previousPage';
    @endphp

    <section class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 shadow-sm">
        <h3 class="text-base font-semibold text-amber-900">Catatan penting</h3>
        <p class="mt-2 text-sm leading-6 text-amber-800">
            Permission tidak dibuat dari UI. Permission baru harus ditambahkan lewat registry dan seeder agar `admin` dan `super_admin` otomatis tetap sinkron.
        </p>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Katalog Permission</h3>
                <p class="mt-1 text-sm text-slate-500">Referensi akses yang sudah tersedia saat ini beserta role yang memakainya.</p>
            </div>

            <div class="mt-5 grid gap-3 lg:grid-cols-[minmax(0,1fr)_220px_160px]">
                <div>
                    <label for="permission-search" class="mb-2 block text-sm font-medium text-slate-700">Cari permission</label>
                    <input
                        id="permission-search"
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Contoh: users, dashboard"
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    >
                </div>

                <div>
                    <label for="permission-group" class="mb-2 block text-sm font-medium text-slate-700">Group</label>
                    <select
                        id="permission-group"
                        wire:model.live="groupFilter"
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    >
                        <option value="">Semua group</option>
                        @foreach ($groupOptions as $group)
                            <option value="{{ $group }}">{{ str($group)->replace('-', ' ')->title() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="permission-per-page" class="mb-2 block text-sm font-medium text-slate-700">Per halaman</label>
                    <select
                        id="permission-per-page"
                        wire:model.live="perPage"
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    >
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="relative">
            <div wire:loading.remove wire:target="{{ $tableLoadingTargets }}">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Permission</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Group</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Dipakai role</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Jumlah role</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($permissionResult->items() as $permission)
                                <tr wire:key="permission-row-{{ $permission->id }}">
                                    <td class="px-6 py-4 font-medium text-slate-900">{{ $permission->name }}</td>
                                    <td class="px-6 py-4 text-slate-700">{{ str($permission->name)->before('.')->replace('-', ' ')->title() }}</td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($permission->roles as $role)
                                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                                                    {{ str($role->name)->replace('_', ' ')->title() }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-slate-700">{{ number_format($permission->roles_count) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center">
                                        <div class="mx-auto max-w-sm">
                                            <h4 class="text-base font-semibold text-slate-900">Permission belum ditemukan</h4>
                                            <p class="mt-2 text-sm text-slate-500">Coba ubah pencarian atau group filter untuk melihat permission yang sudah terdaftar.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-4 border-t border-slate-200 px-6 py-4 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                    <p>
                        Menampilkan {{ $permissionResult->from() ?? 0 }}-{{ $permissionResult->to() ?? 0 }}
                        dari {{ number_format($permissionResult->total()) }} permission
                    </p>

                    {{ $permissionResult->paginator()->links() }}
                </div>
            </div>

            <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                <x-admin.table-skeleton :rows="6" :columns="4" class="shadow-none" />
            </div>
        </div>
    </section>
</div>
