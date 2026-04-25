<div class="space-y-6">
    @php
        $tableLoadingTargets = 'search,perPage,gotoPage,nextPage,previousPage';
        $formLoadingTargets = 'save,createRole,editRole,cancelEditing';
    @endphp

    <section class="grid gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Total role</p>
            <p class="mt-3 text-3xl font-semibold text-slate-900">{{ number_format($roleResult->total()) }}</p>
            <p class="mt-2 text-sm text-slate-500">Gabungan role sistem dan role tambahan yang bisa dipakai modul lain.</p>
        </div>

        <div class="rounded-2xl border border-blue-200 bg-blue-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-blue-700">Role sistem</p>
            <p class="mt-3 text-3xl font-semibold text-blue-900">2</p>
            <p class="mt-2 text-sm text-blue-700">`super_admin` dan `admin` dikunci agar selalu mengikuti registry permission.</p>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-emerald-700">Arah penggunaan</p>
            <p class="mt-3 text-base font-semibold text-emerald-900">Role untuk grouping, permission untuk hak akses final.</p>
            <p class="mt-2 text-sm text-emerald-700">Ini menjaga pembagian akses tetap fleksibel saat modul bertambah.</p>
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.35fr)_minmax(380px,1fr)]">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">Daftar Role</h3>
                        <p class="mt-1 text-sm text-slate-500">Kelola role yang akan dipakai di seluruh sistem, termasuk mapping permission-nya.</p>
                    </div>

                    @can(\App\Enums\PermissionName::RolesCreate->value)
                        <button
                            type="button"
                            wire:click="createRole"
                            class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800"
                        >
                            Tambah Role
                        </button>
                    @endcan
                </div>

                <div class="mt-5 grid gap-3 lg:grid-cols-[minmax(0,1fr)_180px]">
                    <div>
                        <label for="role-search" class="mb-2 block text-sm font-medium text-slate-700">Cari role</label>
                        <input
                            id="role-search"
                            type="text"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Contoh: staff, finance_staff"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            wire:loading.attr="disabled"
                            wire:target="{{ $tableLoadingTargets }}"
                        >
                    </div>

                    <div>
                        <label for="role-per-page" class="mb-2 block text-sm font-medium text-slate-700">Per halaman</label>
                        <select
                            id="role-per-page"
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
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Role</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Tipe</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Permission</th>
                                    <th class="px-6 py-3 text-right font-semibold text-slate-600">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($roleResult->items() as $role)
                                    @php
                                        $isLocked = in_array($role->name, [\App\Enums\RoleName::SuperAdmin->value, \App\Enums\RoleName::Admin->value], true);
                                    @endphp

                                    <tr wire:key="role-row-{{ $role->name }}">
                                        <td class="px-6 py-4">
                                            <div class="font-medium text-slate-900">{{ $role->name }}</div>
                                            <div class="mt-1 text-slate-500">{{ str($role->name)->replace('_', ' ')->title() }}</div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $isLocked ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-700' }}">
                                                {{ $isLocked ? 'Sistem' : 'Editable' }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-slate-700">
                                            {{ number_format($role->permissions_count) }} permission
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            @can(\App\Enums\PermissionName::RolesUpdate->value)
                                                <button
                                                    type="button"
                                                    wire:click="editRole('{{ $role->name }}')"
                                                    class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100"
                                                >
                                                    {{ $isLocked ? 'Lihat' : 'Edit' }}
                                                </button>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-6 py-12 text-center">
                                            <div class="mx-auto max-w-sm">
                                                <h4 class="text-base font-semibold text-slate-900">Role belum ditemukan</h4>
                                                <p class="mt-2 text-sm text-slate-500">Coba ubah pencarian atau tambahkan role baru untuk kebutuhan pembagian akses berikutnya.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-col gap-4 border-t border-slate-200 px-6 py-4 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                        <p>
                            Menampilkan {{ $roleResult->from() ?? 0 }}-{{ $roleResult->to() ?? 0 }}
                            dari {{ number_format($roleResult->total()) }} role
                        </p>

                        {{ $roleResult->paginator()->links() }}
                    </div>
                </div>

                <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                    <x-admin.table-skeleton :rows="6" :columns="4" class="shadow-none" />
                </div>
            </div>
        </section>

        <aside class="relative rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <x-admin.loading-overlay
                :target="$formLoadingTargets"
                message="Memproses formulir role..."
            />

            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">
                        {{ $editingRoleName ? 'Kelola Role' : 'Tambah Role' }}
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $editingRoleName ? 'Atur nama role dan mapping permission yang relevan.' : 'Buat role baru untuk kebutuhan pembagian akses yang lebih spesifik.' }}
                    </p>
                </div>

                @if ($editingRoleName)
                    <button
                        type="button"
                        wire:click="cancelEditing"
                        class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100"
                    >
                        Batal
                    </button>
                @endif
            </div>

            <form wire:submit="save" class="mt-6 space-y-5">
                <div>
                    <label for="role-name" class="mb-2 block text-sm font-medium text-slate-700">Nama role</label>
                    <input
                        id="role-name"
                        type="text"
                        wire:model="name"
                        placeholder="contoh: finance_staff"
                        @disabled($isLockedRole)
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500 disabled:bg-slate-100 disabled:text-slate-500"
                        wire:loading.attr="disabled"
                        wire:target="{{ $formLoadingTargets }}"
                    >
                    <p class="mt-2 text-sm text-slate-500">
                        Gunakan huruf kecil dan underscore agar konsisten di codebase.
                    </p>
                    @error('name')
                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                @if ($isLockedRole)
                    <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                        Role ini dikelola otomatis oleh sistem. `admin` dan `super_admin` selalu mengikuti seluruh permission dari registry.
                    </div>
                @endif

                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <label class="block text-sm font-medium text-slate-700">Permission</label>
                        <span class="text-xs text-slate-500">{{ count($selectedPermissions) }} dipilih</span>
                    </div>

                    <div class="max-h-[28rem] space-y-4 overflow-y-auto rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                        @foreach ($permissionGroups as $group => $permissions)
                            <div class="space-y-3">
                                <div>
                                    <h4 class="text-sm font-semibold text-slate-900">{{ str($group)->replace('-', ' ')->title() }}</h4>
                                    <p class="text-xs text-slate-500">Kelompok permission `{{ $group }}`.</p>
                                </div>

                                <div class="grid gap-3">
                                    @foreach ($permissions as $permission)
                                        <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm text-slate-700">
                                            <input
                                                type="checkbox"
                                                value="{{ $permission }}"
                                                wire:model="selectedPermissions"
                                                @disabled($isLockedRole)
                                                class="mt-0.5 rounded border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-500"
                                                wire:loading.attr="disabled"
                                                wire:target="{{ $formLoadingTargets }}"
                                            >
                                            <span>{{ $permission }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @error('selectedPermissions.*')
                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                @unless($isLockedRole)
                    <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-5">
                        @if ($editingRoleName)
                            <button
                                type="button"
                                wire:click="cancelEditing"
                                class="inline-flex items-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                                wire:loading.attr="disabled"
                                wire:target="{{ $formLoadingTargets }}"
                            >
                                Batal
                            </button>
                        @endif

                        <x-admin.loading-button target="save" :loading="$editingRoleName ? 'Menyimpan role...' : 'Membuat role...'">
                            {{ $editingRoleName ? 'Simpan Role' : 'Buat Role' }}
                        </x-admin.loading-button>
                    </div>
                @endunless
            </form>
        </aside>
    </div>
</div>
