<div class="space-y-6">
    @php
        $tableLoadingTargets = 'search,perPage,gotoPage,nextPage,previousPage,setSection';
        $formLoadingTargets = 'save,create,edit';
        $deleteLoadingTargets = 'deleteRecord';
        $deletePolicy = $currentSection['delete_policy'] ?? 'delete_unused';
    @endphp

    <section class="grid gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Area master</p>
            <p class="mt-3 text-3xl font-semibold text-slate-900">{{ number_format(count($sectionGroups), 0, ',', '.') }}</p>
            <p class="mt-2 text-sm text-slate-500">Kelompok referensi yang dipakai lintas modul.</p>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-emerald-700">Skema aman</p>
            <p class="mt-3 text-lg font-semibold text-emerald-900">Nonaktif dulu, hapus hanya jika aman</p>
            <p class="mt-2 text-sm text-emerald-700">Data yang sudah dipakai tetap terjaga untuk histori existing.</p>
        </div>

        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-amber-700">Aturan hapus</p>
            <p class="mt-3 text-lg font-semibold text-amber-900">
                {{ $deletePolicy === 'archive_only' ? 'Hanya nonaktif' : 'Bisa hapus jika belum dipakai' }}
            </p>
            <p class="mt-2 text-sm text-amber-700">{{ $currentSection['label'] }} mengikuti aturan ini.</p>
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-[240px_minmax(0,1.15fr)_minmax(340px,0.85fr)]">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div>
                <h3 class="text-base font-semibold text-slate-900">Kelompok Master</h3>
                <p class="mt-1 text-sm text-slate-500">Pilih area referensi yang ingin diatur.</p>
            </div>

            <div class="mt-5 space-y-5">
                @foreach ($sectionGroups as $group => $sections)
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-400">{{ $group }}</p>

                        <div class="mt-3 space-y-2">
                            @foreach ($sections as $key => $sectionConfig)
                                <button
                                    type="button"
                                    wire:click="setSection('{{ $key }}')"
                                    wire:key="master-section-{{ $key }}"
                                    class="{{ $key === $this->section ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50' }} block w-full rounded-xl border px-3 py-3 text-left transition"
                                >
                                    <div class="text-sm font-semibold">{{ $sectionConfig['label'] }}</div>
                                    <div class="mt-1 text-xs leading-5 text-slate-500">{{ $sectionConfig['description'] }}</div>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">{{ $currentSection['label'] }}</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ $currentSection['description'] }}</p>
                    </div>

                    <button
                        type="button"
                        wire:click="create"
                        class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800"
                    >
                        Tambah Data
                    </button>
                </div>

                <div class="mt-5 grid gap-3 sm:grid-cols-[minmax(0,1fr)_160px]">
                    <div>
                        <label for="master-search" class="mb-2 block text-sm font-medium text-slate-700">Cari</label>
                        <input
                            id="master-search"
                            type="text"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Cari data master"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            wire:loading.attr="disabled"
                            wire:target="{{ $tableLoadingTargets }}"
                        >
                    </div>

                    <div>
                        <label for="master-per-page" class="mb-2 block text-sm font-medium text-slate-700">Per halaman</label>
                        <select
                            id="master-per-page"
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
                    <div class="divide-y divide-slate-100">
                        @forelse ($records as $record)
                            <div wire:key="master-record-{{ $record->id }}" class="flex flex-col gap-4 px-6 py-4 lg:flex-row lg:items-start lg:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-semibold text-slate-900">{{ $this->recordLabel($record) }}</p>

                                        <x-admin.status-badge :tone="$record->is_active ? 'success' : 'warning'">
                                            {{ $record->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </x-admin.status-badge>
                                    </div>

                                    @if ($this->recordMeta($record) !== '')
                                        <p class="mt-1 text-sm text-slate-500">{{ $this->recordMeta($record) }}</p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        wire:click="edit('{{ $record->id }}')"
                                        class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100"
                                    >
                                        Edit
                                    </button>

                                    <button
                                        type="button"
                                        wire:click="confirmDelete('{{ $record->id }}')"
                                        class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium text-rose-700 transition hover:bg-rose-50"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="px-6 py-12 text-center">
                                <div class="mx-auto max-w-sm">
                                    <h4 class="text-base font-semibold text-slate-900">Belum ada data yang cocok</h4>
                                    <p class="mt-2 text-sm text-slate-500">Coba ubah kata kunci pencarian atau tambahkan data master baru.</p>
                                </div>
                            </div>
                        @endforelse
                    </div>

                    <div class="flex flex-col gap-4 border-t border-slate-200 px-6 py-4 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                        <p>
                            Menampilkan {{ $records->firstItem() ?? 0 }}-{{ $records->lastItem() ?? 0 }}
                            dari {{ number_format($records->total(), 0, ',', '.') }} data
                        </p>

                        {{ $records->links() }}
                    </div>
                </div>

                <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                    <x-admin.table-skeleton rows="6" columns="4" class="shadow-none" />
                </div>
            </div>
        </section>

        <aside class="relative rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <x-admin.loading-overlay
                :target="$formLoadingTargets"
                message="Menyimpan master data..."
            />

            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">
                        {{ $editingId ? 'Edit '.$currentSection['label'] : 'Tambah '.$currentSection['label'] }}
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $editingId ? 'Perbarui referensi yang sudah ada tanpa mengganggu histori data existing.' : 'Tambahkan referensi baru agar bisa langsung dipakai di form terkait.' }}
                    </p>
                </div>

                @if ($editingId)
                    <button
                        type="button"
                        wire:click="create"
                        class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100"
                    >
                        Batal
                    </button>
                @endif
            </div>

            <form wire:submit="save" class="mt-6 space-y-5">
                @foreach ($currentSection['fields'] as $field)
                    <div>
                        @if ($field['type'] === 'checkbox')
                            <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                                <input
                                    type="checkbox"
                                    wire:model="form.{{ $field['name'] }}"
                                    class="mt-1 rounded border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-500"
                                >
                                <span>
                                    <span class="block text-sm font-medium text-slate-900">{{ $field['label'] }}</span>
                                    <span class="mt-1 block text-xs text-slate-500">Nonaktifkan jika item tidak boleh dipakai di input baru.</span>
                                </span>
                            </label>
                        @elseif ($field['type'] === 'textarea')
                            <label for="field-{{ $field['name'] }}" class="mb-2 block text-sm font-medium text-slate-700">
                                {{ $field['label'] }}@if ($field['required'] ?? false) * @endif
                            </label>
                            <textarea
                                id="field-{{ $field['name'] }}"
                                wire:model="form.{{ $field['name'] }}"
                                rows="4"
                                placeholder="{{ $field['placeholder'] ?? '' }}"
                                class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            ></textarea>
                        @elseif ($field['type'] === 'select')
                            <label for="field-{{ $field['name'] }}" class="mb-2 block text-sm font-medium text-slate-700">
                                {{ $field['label'] }}@if ($field['required'] ?? false) * @endif
                            </label>
                            <select
                                id="field-{{ $field['name'] }}"
                                wire:model.live="form.{{ $field['name'] }}"
                                class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                <option value="">Pilih {{ strtolower($field['label']) }}</option>
                                @foreach (($fieldOptions[$field['name']] ?? collect()) as $option)
                                    <option value="{{ $option->id }}">
                                        {{ $option->name ?? $option->title ?? $option->code ?? $option->id }}{{ ! $option->is_active ? ' (nonaktif)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <label for="field-{{ $field['name'] }}" class="mb-2 block text-sm font-medium text-slate-700">
                                {{ $field['label'] }}@if ($field['required'] ?? false) * @endif
                            </label>
                            <input
                                id="field-{{ $field['name'] }}"
                                type="{{ $field['type'] === 'number' ? 'number' : $field['type'] }}"
                                @if (isset($field['min'])) min="{{ $field['min'] }}" @endif
                                wire:model="form.{{ $field['name'] }}"
                                placeholder="{{ $field['placeholder'] ?? '' }}"
                                class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            >
                        @endif

                        @error('form.'.$field['name'])
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                    @if ($deletePolicy === 'archive_only')
                        Gunakan status nonaktif jika data sudah tidak dipakai lagi untuk input baru. Histori existing akan tetap aman.
                    @else
                        Data yang belum dipakai bisa dihapus permanen. Jika sudah dipakai, ubah ke nonaktif.
                    @endif
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-5">
                    @if ($editingId)
                        <button
                            type="button"
                            wire:click="create"
                            class="inline-flex items-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            Reset
                        </button>
                    @endif

                    <x-admin.loading-button target="save" :loading="$editingId ? 'Menyimpan perubahan...' : 'Menyimpan data...'">
                        {{ $editingId ? 'Simpan Perubahan' : 'Simpan Data' }}
                    </x-admin.loading-button>
                </div>
            </form>
        </aside>
    </div>

    @if ($showDeleteModal)
        <x-admin.modal-shell
            :show="true"
            title="Konfirmasi Hapus Master Data"
            :target="$deleteLoadingTargets"
            message="Memeriksa dan menghapus data..."
            closeAction="cancelDelete"
            maxWidth="xl"
        >
            <div class="space-y-5">
                <div>
                    <p class="text-sm font-medium text-slate-900">{{ $deleteRecordLabel }}</p>
                    <p class="mt-2 text-sm text-slate-600">{{ $deleteResolution['message'] ?? '' }}</p>
                </div>

                @if (! empty($deleteResolution['usage']))
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-4">
                        <p class="text-sm font-semibold text-amber-900">Pemakaian terdeteksi</p>
                        <div class="mt-3 space-y-2 text-sm text-amber-800">
                            @foreach ($deleteResolution['usage'] as $usage)
                                <div class="flex items-center justify-between gap-4">
                                    <span>{{ $usage['label'] }}</span>
                                    <span class="font-semibold">{{ number_format($usage['count'], 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @error('delete')
                    <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        {{ $message }}
                    </div>
                @enderror

                <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-5">
                    <button
                        type="button"
                        wire:click="cancelDelete"
                        class="inline-flex items-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Tutup
                    </button>

                    @if ($deleteResolution['can_delete'] ?? false)
                        <x-admin.loading-button
                            type="button"
                            variant="danger"
                            target="deleteRecord"
                            loading="Menghapus data..."
                            wire:click="deleteRecord"
                        >
                            Hapus Permanen
                        </x-admin.loading-button>
                    @endif
                </div>
            </div>
        </x-admin.modal-shell>
    @endif
</div>
