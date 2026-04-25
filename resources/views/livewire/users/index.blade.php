<div class="space-y-6">
    @php
        $tableLoadingTargets = 'search,statusFilter,roleFilter,perPage,gotoPage,nextPage,previousPage';
        $formLoadingTargets = 'save,createUser,editUser,cancelEditing';
    @endphp

    <section class="grid gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Total pengguna</p>
            <p class="mt-3 text-3xl font-semibold text-slate-900">{{ number_format($stats['total']) }}</p>
            <p class="mt-2 text-sm text-slate-500">Semua akun yang sudah tercatat di sistem.</p>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-emerald-700">Akun aktif</p>
            <p class="mt-3 text-3xl font-semibold text-emerald-900">{{ number_format($stats['active']) }}</p>
            <p class="mt-2 text-sm text-emerald-700">Akun yang bisa langsung masuk ke dashboard.</p>
        </div>

        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-amber-700">Password sementara</p>
            <p class="mt-3 text-3xl font-semibold text-amber-900">{{ number_format($stats['must_change_password']) }}</p>
            <p class="mt-2 text-sm text-amber-700">Biasanya berasal dari akun baru atau reset password.</p>
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.5fr)_minmax(360px,1fr)]">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">Daftar Pengguna</h3>
                        <p class="mt-1 text-sm text-slate-500">Kelola akun awal, status, dan pembagian role dari satu tempat.</p>
                    </div>

                    @can(\App\Enums\PermissionName::UsersCreate->value)
                        <button
                            type="button"
                            wire:click="createUser"
                            class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800"
                        >
                            Tambah Pengguna
                        </button>
                    @endcan
                </div>

                <div class="mt-5 grid gap-3 lg:grid-cols-4">
                    <div class="lg:col-span-1">
                        <label for="user-search" class="mb-2 block text-sm font-medium text-slate-700">Cari</label>
                        <input
                            id="user-search"
                            type="text"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Nama atau email"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            wire:loading.attr="disabled"
                            wire:target="{{ $tableLoadingTargets }}"
                        >
                    </div>

                    <div>
                        <label for="status-filter" class="mb-2 block text-sm font-medium text-slate-700">Status</label>
                        <select
                            id="status-filter"
                            wire:model.live="statusFilter"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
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
                        <label for="role-filter" class="mb-2 block text-sm font-medium text-slate-700">Role</label>
                        <select
                            id="role-filter"
                            wire:model.live="roleFilter"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            wire:loading.attr="disabled"
                            wire:target="{{ $tableLoadingTargets }}"
                        >
                            <option value="">Semua role</option>
                            @foreach ($roles as $roleName)
                                <option value="{{ $roleName }}">{{ str($roleName)->replace('_', ' ')->title() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="user-per-page" class="mb-2 block text-sm font-medium text-slate-700">Per halaman</label>
                        <select
                            id="user-per-page"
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
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Pengguna</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Role</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Identitas</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Login terakhir</th>
                                    <th class="px-6 py-3 text-right font-semibold text-slate-600">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($userResult->items() as $user)
                                    <tr wire:key="user-row-{{ $user->id }}" class="align-top">
                                        <td class="px-6 py-4">
                                            <div class="font-medium text-slate-900">{{ $user->name }}</div>
                                            <div class="mt-1 text-slate-500">{{ $user->email }}</div>

                                            @if ($user->must_change_password)
                                                <span class="mt-3 inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-800">
                                                    Password sementara
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-slate-700">
                                            {{ str($user->roles->first()?->name ?? 'belum_diatur')->replace('_', ' ')->title() }}
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="font-medium text-slate-900">
                                                {{ $user->identityType()?->label() ?? 'Belum ditautkan' }}
                                            </div>
                                            <div class="mt-1 text-slate-500">
                                                {{ $user->profileable?->full_name ?? 'Akan disiapkan mengikuti role' }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            @php
                                                $statusStyles = match ($user->status) {
                                                    \App\Enums\UserStatus::Active => 'bg-emerald-100 text-emerald-800',
                                                    \App\Enums\UserStatus::Inactive => 'bg-slate-200 text-slate-700',
                                                    \App\Enums\UserStatus::Suspended => 'bg-rose-100 text-rose-700',
                                                };
                                            @endphp

                                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $statusStyles }}">
                                                {{ $statusOptions[$user->status->value] ?? str($user->status->value)->replace('_', ' ')->title() }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-slate-500">
                                            {{ $user->last_login_at?->timezone(config('app.timezone'))->format('d M Y H:i') ?? 'Belum pernah login' }}
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            @can(\App\Enums\PermissionName::UsersUpdate->value)
                                                <button
                                                    type="button"
                                                    wire:click="editUser('{{ $user->id }}')"
                                                    class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100"
                                                >
                                                    Edit
                                                </button>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-12 text-center">
                                            <div class="mx-auto max-w-sm">
                                                <h4 class="text-base font-semibold text-slate-900">Belum ada data yang cocok</h4>
                                                <p class="mt-2 text-sm text-slate-500">Coba ubah filter pencarian atau tambahkan pengguna baru untuk memulai.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-col gap-4 border-t border-slate-200 px-6 py-4 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                        <p>
                            Menampilkan {{ $userResult->from() ?? 0 }}-{{ $userResult->to() ?? 0 }}
                            dari {{ number_format($userResult->total()) }} pengguna
                        </p>

                        {{ $userResult->paginator()->links() }}
                    </div>
                </div>

                <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                    <x-admin.table-skeleton :rows="6" :columns="6" class="shadow-none" />
                </div>
            </div>
        </section>

        <aside class="relative rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <x-admin.loading-overlay
                :target="$formLoadingTargets"
                message="Memproses formulir pengguna..."
            />

            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">
                        {{ $editingUserId ? 'Edit Pengguna' : 'Tambah Pengguna' }}
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $editingUserId ? 'Perbarui data akun, role, dan status akses pengguna.' : 'Buat akun awal lengkap dengan role dan permission dasar.' }}
                    </p>
                </div>

                @if ($editingUserId)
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
                    <label for="user-name" class="mb-2 block text-sm font-medium text-slate-700">Nama</label>
                    <input
                        id="user-name"
                        type="text"
                        wire:model="name"
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="{{ $formLoadingTargets }}"
                    >
                    @error('name')
                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="user-email" class="mb-2 block text-sm font-medium text-slate-700">Email</label>
                    <input
                        id="user-email"
                        type="email"
                        wire:model="email"
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="{{ $formLoadingTargets }}"
                    >
                    @error('email')
                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="user-role" class="mb-2 block text-sm font-medium text-slate-700">Role</label>
                        <select
                            id="user-role"
                            wire:model="role"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            wire:loading.attr="disabled"
                            wire:target="{{ $formLoadingTargets }}"
                        >
                            @foreach ($roles as $roleName)
                                <option value="{{ $roleName }}">{{ str($roleName)->replace('_', ' ')->title() }}</option>
                            @endforeach
                        </select>
                        @error('role')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                        <p class="mt-2 text-sm text-slate-500">
                            Role juga menentukan relasi polymorphic user ke data staf, guru, siswa, atau orang tua.
                        </p>
                    </div>

                    <div>
                        <label for="user-status" class="mb-2 block text-sm font-medium text-slate-700">Status akun</label>
                        <select
                            id="user-status"
                            wire:model="status"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            wire:loading.attr="disabled"
                            wire:target="{{ $formLoadingTargets }}"
                        >
                            @foreach ($statusOptions as $statusValue => $statusLabel)
                                <option value="{{ $statusValue }}">{{ $statusLabel }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="user-password" class="mb-2 block text-sm font-medium text-slate-700">
                        {{ $editingUserId ? 'Password baru' : 'Password awal' }}
                    </label>
                    <input
                        id="user-password"
                        type="password"
                        wire:model="password"
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="{{ $formLoadingTargets }}"
                    >
                    <p class="mt-2 text-sm text-slate-500">
                        {{ $editingUserId ? 'Kosongkan jika password tidak ingin diubah. Jika diubah, password akan ditandai sebagai password sementara agar user mendapat pengingat keamanan saat login berikutnya.' : 'Password awal akan ditandai sebagai password sementara. User tetap bisa bekerja, tetapi akan mendapat pengingat untuk menggantinya.' }}
                    </p>
                    @error('password')
                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="user-password-confirmation" class="mb-2 block text-sm font-medium text-slate-700">Konfirmasi password</label>
                    <input
                        id="user-password-confirmation"
                        type="password"
                        wire:model="password_confirmation"
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="{{ $formLoadingTargets }}"
                    >
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-5">
                    @if ($editingUserId)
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

                    <x-admin.loading-button target="save" :loading="$editingUserId ? 'Menyimpan perubahan...' : 'Menyimpan pengguna...'">
                        {{ $editingUserId ? 'Simpan Perubahan' : 'Simpan Pengguna' }}
                    </x-admin.loading-button>
                </div>
            </form>
        </aside>
    </div>
</div>
