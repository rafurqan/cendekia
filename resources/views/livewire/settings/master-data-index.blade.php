<div class="space-y-6">
    @php
        $currentGroup = $currentSection['group'];
        $tableLoadingTargets = 'search,perPage,gotoPage,nextPage,previousPage';
        $toggleLoadingTargets = 'toggleStatus';
        $deleteLoadingTargets = 'deleteRecord';
        $deletePolicy = $currentSection['delete_policy'] ?? 'delete_unused';
    @endphp

    @if (session('status'))
        <section class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900 shadow-sm">
            {{ session('status') }}
        </section>
    @endif

    @if ($bannerMessage !== '')
        <section class="rounded-2xl border px-5 py-4 text-sm shadow-sm {{ $bannerStyle === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' }}">
            {{ $bannerMessage }}
        </section>
    @endif

    <section class="grid gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Kelompok master</p>
            <p class="mt-3 text-3xl font-semibold text-slate-900">{{ number_format(count($sectionGroups), 0, ',', '.') }}</p>
            <p class="mt-2 text-sm text-slate-500">Anggota, akademik, dan administrasi.</p>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-emerald-700">Section tersedia</p>
            <p class="mt-3 text-3xl font-semibold text-emerald-900">{{ number_format($sectionCount, 0, ',', '.') }}</p>
            <p class="mt-2 text-sm text-emerald-700">Pilih group, lalu pilih submenu untuk buka list.</p>
        </div>

        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-amber-700">Skema aksi</p>
            <p class="mt-3 text-lg font-semibold text-amber-900">Status on/off, tambah/edit via popup</p>
            <p class="mt-2 text-sm text-amber-700">Delete tetap dicek aman atau tidak sebelum dijalankan.</p>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <div class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold uppercase tracking-[0.16em] text-slate-600">
                    Menu Master Data
                </div>
                <h3 class="mt-4 text-lg font-semibold text-slate-900">Pilih kelompok pengaturan</h3>
                <p class="mt-1 max-w-3xl text-sm text-slate-500">Tahap pertama pilih group. Tahap kedua pilih submenu section di dalam group tersebut.</p>
            </div>
        </div>

        <div class="mt-5 grid gap-3 md:grid-cols-3">
            @foreach ($sectionGroups as $group => $sections)
                <a
                    href="{{ route('settings.master-data', ['section' => array_key_first($sections)]) }}"
                    wire:navigate
                    class="{{ $group === $currentGroup ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50' }} rounded-2xl border px-4 py-4 transition"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold">{{ $group }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ count($sections) }} submenu tersedia.</p>
                        </div>
                        <span class="rounded-full bg-white/80 px-2.5 py-1 text-xs font-semibold text-slate-500">{{ count($sections) }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <div class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">
                    {{ $currentGroup }}
                </div>
                <h3 class="mt-4 text-lg font-semibold text-slate-900">Pilih submenu {{ strtolower($currentGroup) }}</h3>
                <p class="mt-1 max-w-3xl text-sm text-slate-500">Setelah submenu dipilih, list record untuk section tersebut tampil di bawah.</p>
            </div>

            @if ($canUpdate)
                <button
                    type="button"
                    wire:click="openCreateModal"
                    class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800"
                >
                    Tambah {{ $currentSection['label'] }}
                </button>
            @endif
        </div>

        <div class="mt-5 flex flex-wrap gap-3">
            @foreach ($currentGroupSections as $key => $sectionConfig)
                <a
                    href="{{ route('settings.master-data', ['section' => $key]) }}"
                    wire:navigate
                    class="{{ $key === $this->section ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50' }} rounded-2xl border px-4 py-3 transition"
                >
                    <div class="text-sm font-semibold">{{ $sectionConfig['label'] }}</div>
                    <div class="mt-1 text-xs leading-5 text-slate-500">{{ $sectionConfig['description'] }}</div>
                </a>
            @endforeach
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <div class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold uppercase tracking-[0.16em] text-slate-600">
                    {{ $currentSection['group'] }}
                </div>
                <h3 class="mt-4 text-lg font-semibold text-slate-900">{{ $currentSection['label'] }}</h3>
                <p class="mt-1 max-w-3xl text-sm text-slate-500">{{ $currentSection['description'] }}</p>
            </div>

            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                <p class="font-semibold">
                    {{ $deletePolicy === 'archive_only' ? 'Status bisa on/off, delete dibatasi' : 'Status bisa on/off, delete jika belum dipakai' }}
                </p>
                <p class="mt-1 text-amber-800">
                    {{ $deletePolicy === 'archive_only' ? 'Section ini menjaga histori existing, jadi nonaktifkan record dari toggle status jika tidak dipakai lagi.' : 'Section ini boleh dihapus permanen bila record belum dipakai modul lain.' }}
                </p>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_160px]">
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
                        <div wire:key="master-record-{{ $record->id }}" class="flex flex-col gap-4 px-6 py-5 xl:flex-row xl:items-start xl:justify-between">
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

                            @if ($canUpdate)
                                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-end">
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                                        <div class="flex items-center gap-3">
                                            <span class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Status</span>
                                            <x-admin.toggle
                                                :checked="$record->is_active"
                                                on-label="Aktif"
                                                off-label="Nonaktif"
                                                wire:change="toggleStatus('{{ $record->id }}')"
                                                wire:loading.attr="disabled"
                                                wire:target="{{ $toggleLoadingTargets }}"
                                            />
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        wire:click="openEditModal('{{ $record->id }}')"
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
                            @endif
                        </div>
                    @empty
                        <div class="px-6 py-12 text-center">
                            <div class="mx-auto max-w-sm">
                                <h4 class="text-base font-semibold text-slate-900">Belum ada data yang cocok</h4>
                                <p class="mt-2 text-sm text-slate-500">Coba ubah kata kunci pencarian atau tambahkan record baru lewat popup tambah data.</p>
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

    @if ($showFormModal)
        <x-admin.modal-shell
            :show="true"
            :title="$this->formModalTitle()"
            :description="$this->formModalDescription()"
            maxWidth="3xl"
            target="save"
            :message="$this->formSubmitLoadingLabel()"
            closeAction="closeFormModal"
        >
            <form wire:submit="save" class="space-y-6">
                @if ($editingId && $modalRecordLabel)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <p class="text-sm font-semibold text-slate-900">{{ $modalRecordLabel }}</p>
                        @if ($modalRecordMeta !== '')
                            <p class="mt-1 text-sm text-slate-500">{{ $modalRecordMeta }}</p>
                        @endif
                    </div>
                @endif

                <div class="grid gap-5 md:grid-cols-2">
                    @foreach ($currentSection['fields'] as $field)
                        @php
                            $isTextarea = $field['type'] === 'textarea';
                            $isCheckbox = $field['type'] === 'checkbox';
                        @endphp

                        <div @class(['md:col-span-2' => $isTextarea || $isCheckbox])>
                            @if ($isCheckbox)
                                <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                                    <input
                                        type="checkbox"
                                        wire:model="form.{{ $field['name'] }}"
                                        class="mt-1 rounded border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-500"
                                    >
                                    <span>
                                        <span class="block text-sm font-medium text-slate-900">{{ $field['label'] }}</span>
                                        <span class="mt-1 block text-xs text-slate-500">Nonaktifkan jika item tidak boleh dipakai lagi untuk input baru.</span>
                                    </span>
                                </label>
                            @elseif ($isTextarea)
                                <label for="field-{{ $field['name'] }}" class="mb-2 block text-sm font-medium text-slate-700">
                                    {{ $field['label'] }}@if ($field['required'] ?? false) * @endif
                                </label>
                                <textarea
                                    id="field-{{ $field['name'] }}"
                                    wire:model="form.{{ $field['name'] }}"
                                    rows="5"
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
                </div>

                <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                    Delete permanen tetap dilakukan dari list agar sistem bisa mengecek pemakaian record sebelum dihapus.
                </div>

                <div class="flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-end">
                    <button
                        type="button"
                        wire:click="closeFormModal"
                        class="inline-flex items-center justify-center rounded-2xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Batal
                    </button>

                    <x-admin.loading-button target="save" :loading="$this->formSubmitLoadingLabel()">
                        {{ $this->formSubmitLabel() }}
                    </x-admin.loading-button>
                </div>
            </form>
        </x-admin.modal-shell>
    @endif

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
