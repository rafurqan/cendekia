<div class="space-y-6">
    @php
        $tableLoadingTargets = 'search,statusFilter,perPage,gotoPage,nextPage,previousPage,institutionFilter,resetFilters';
        $saveLoadingTarget = 'saveYear';
        $deleteLoadingTarget = 'deleteYear';
    @endphp

    @if ($bannerMessage !== '')
        <section class="rounded-2xl border px-5 py-4 text-sm shadow-sm {{ $bannerStyle === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' }}">
            {{ $bannerMessage }}
        </section>
    @endif

    <section class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.stat-card label="Tahun Ajaran" :value="number_format($stats['total'], 0, ',', '.')" />
        <x-admin.stat-card label="Aktif" :value="number_format($stats['active'], 0, ',', '.')" tone="emerald" />
        <x-admin.stat-card label="Periode Dasar" :value="number_format($stats['periods'], 0, ',', '.')" tone="blue" />
        <x-admin.stat-card label="Dipakai" :value="number_format($stats['used_years'], 0, ',', '.')" tone="amber" />
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <div class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold uppercase tracking-[0.16em] text-slate-600">
                    Konteks Tahun Ajaran
                </div>
                <h3 class="mt-4 text-lg font-semibold text-slate-900">Tahun ajaran global</h3>
                <p class="mt-1 max-w-3xl text-sm text-slate-500">Status aktif berarti tahun ajaran boleh dipakai untuk setup kelas, jadwal, siswa, atau PPDB. Tahun berjalan dan tahun persiapan boleh sama-sama aktif.</p>
            </div>

            @if ($canManage)
                <button
                    type="button"
                    wire:click="openCreateYearModal"
                    class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800"
                >
                    Tambah Tahun Ajaran
                </button>
            @endif
        </div>

        <div class="mt-5 grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(280px,360px)]">
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-4">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Tahun ajaran aktif</p>

                @if ($activeYears->isNotEmpty())
                    <div class="mt-3 space-y-2">
                        @foreach ($activeYears as $activeYear)
                            <div class="flex flex-col gap-2 rounded-xl bg-white/70 px-3 py-3 sm:flex-row sm:items-start sm:justify-between">
                                <div>
                                    <p class="text-sm font-semibold text-emerald-950">{{ $activeYear->name }}</p>
                                    <p class="mt-1 text-xs text-emerald-800">{{ $activeYear->start_date?->format('d M Y') }} - {{ $activeYear->end_date?->format('d M Y') }}</p>
                                </div>
                                <x-admin.status-badge tone="success">Aktif</x-admin.status-badge>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-3 text-sm text-amber-800">Belum ada tahun ajaran aktif. Tambah tahun ajaran baru atau aktifkan salah satu record.</p>
                @endif
            </div>

            <div>
                <label for="academic-year-institution" class="mb-2 block text-sm font-medium text-slate-700">Konteks Periode Instansi</label>
                <select
                    id="academic-year-institution"
                    wire:model.live="institutionFilter"
                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                    wire:loading.attr="disabled"
                    wire:target="{{ $tableLoadingTargets }}"
                >
                        <option value="">Tanpa konteks instansi</option>
                    @foreach ($institutions as $institution)
                        <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                    @endforeach
                </select>

                @if ($selectedInstitution)
                    <p class="mt-2 text-xs leading-5 text-slate-500">
                        Menampilkan periode operasional untuk instansi ini. Mode periode: <span class="font-semibold text-slate-700">{{ $selectedInstitution->academic_term_mode }}</span>.
                        Default JP: <span class="font-semibold text-slate-700">{{ $selectedInstitution->jp_duration_minutes }} menit</span>.
                    </p>
                @endif
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">
                        List Tahun Ajaran
                    </div>
                    <h3 class="mt-4 text-lg font-semibold text-slate-900">Data tahun ajaran dan periode</h3>
                    <p class="mt-1 max-w-3xl text-sm text-slate-500">Setiap tahun ajaran hanya satu record. Periode akademik dasar hanya Ganjil dan Genap; pilih instansi jika perlu melihat kurikulum operasional per instansi.</p>
                </div>
            </div>

            <x-admin.filter-toolbar margin-class="mt-5" filtersClass="grid-cols-1 md:grid-cols-3" actionsClass="sm:grid-cols-2">
                <x-slot:search>
                    <x-admin.search-input
                        id="academic-year-search"
                        label="Cari tahun ajaran"
                        placeholder="Cari 2026/2027"
                        wire:model.live.debounce.300ms="search"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    />
                </x-slot:search>

                <x-slot:filters>
                    <div>
                        <label for="academic-year-status" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Status</label>
                        <select
                            id="academic-year-status"
                            wire:model.live="statusFilter"
                            class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            wire:loading.attr="disabled"
                            wire:target="{{ $tableLoadingTargets }}"
                        >
                            <option value="">Semua status</option>
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>

                    <div>
                        <label for="academic-year-per-page" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Per halaman</label>
                        <select
                            id="academic-year-per-page"
                            wire:model.live="perPage"
                            class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            wire:loading.attr="disabled"
                            wire:target="{{ $tableLoadingTargets }}"
                        >
                            @foreach ($perPageOptions as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-end">
                        <button
                            type="button"
                            wire:click="resetFilters"
                            class="inline-flex h-10 w-full items-center justify-center rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900"
                            wire:loading.attr="disabled"
                            wire:target="{{ $tableLoadingTargets }}"
                        >
                            Reset Filter
                        </button>
                    </div>
                </x-slot:filters>
            </x-admin.filter-toolbar>
        </div>

        <div class="relative">
            <div wire:loading.remove wire:target="{{ $tableLoadingTargets }}">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <th class="px-6 py-3">Tahun Ajaran</th>
                                <th class="px-6 py-3">Periode</th>
                                <th class="px-6 py-3">Pemakaian</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($years as $year)
                                <tr wire:key="academic-year-{{ $year->id }}" class="align-top">
                                    <td class="px-6 py-5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="font-semibold text-slate-900">{{ $year->name }}</p>
                                            <x-admin.status-badge :tone="$year->is_active ? 'success' : 'neutral'">
                                                {{ $year->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </x-admin.status-badge>
                                        </div>
                                        <p class="mt-1 text-sm text-slate-500">Tahun ajaran global</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $year->start_date?->format('d M Y') }} - {{ $year->end_date?->format('d M Y') }}</p>
                                    </td>
                                    <td class="px-6 py-5">
                                        @if ($institutionFilter !== '' && $year->academicPeriods->isNotEmpty())
                                            <div class="space-y-2">
                                                @foreach ($year->academicPeriods as $period)
                                                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3">
                                                        <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                                            <div>
                                                                <div class="font-semibold text-slate-900">{{ $period->academicTerm?->name ?? $period->code }}</div>
                                                                <div class="mt-1 text-xs text-slate-500">{{ $period->start_date?->format('d M Y') }} - {{ $period->end_date?->format('d M Y') }}</div>
                                                                <div class="mt-1 text-xs text-slate-500">Kurikulum: {{ $period->curriculum?->name ?? '-' }}</div>
                                                            </div>
                                                            <x-admin.status-badge :tone="$period->is_active ? 'success' : 'neutral'">
                                                                {{ $period->is_active ? 'Aktif' : 'Periode' }}
                                                            </x-admin.status-badge>
                                                        </div>

                                                        @if ($canManage)
                                                            <div class="mt-3 grid gap-2 sm:grid-cols-[minmax(0,1fr)_auto]">
                                                                <select
                                                                    wire:change="updatePeriodCurriculum('{{ $period->id }}', $event.target.value)"
                                                                    class="block h-9 w-full rounded-xl border-slate-300 text-xs shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                                                >
                                                                    @foreach ($curriculums as $curriculum)
                                                                        <option value="{{ $curriculum->id }}" @selected($period->curriculum_id === $curriculum->id)>{{ $curriculum->name }}</option>
                                                                    @endforeach
                                                                </select>

                                                                @if (! $period->is_active)
                                                                    <button type="button" wire:click="activatePeriod('{{ $period->id }}')" class="inline-flex h-9 items-center justify-center rounded-xl border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 transition hover:border-emerald-300 hover:text-emerald-700">
                                                                        Aktifkan
                                                                    </button>
                                                                @endif
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @elseif ($year->academicTerms->isNotEmpty())
                                            <div class="space-y-2">
                                                @foreach ($year->academicTerms as $term)
                                                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3">
                                                        <div class="font-semibold text-slate-900">{{ $term->name }}</div>
                                                        <div class="mt-1 text-xs text-slate-500">{{ $term->start_date?->format('d M Y') }} - {{ $term->end_date?->format('d M Y') }}</div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <p class="rounded-xl border border-dashed border-slate-300 px-3 py-3 text-xs text-slate-500">Periode dasar belum dibuat.</p>
                                        @endif
                                    </td>
                                    <td class="px-6 py-5">
                                        <div class="grid gap-2 text-xs text-slate-600">
                                            <div class="flex items-center justify-between gap-4 rounded-lg bg-slate-50 px-3 py-2">
                                                <span>Periode dasar</span>
                                                <span class="font-semibold text-slate-900">{{ number_format($year->academic_terms_count, 0, ',', '.') }}</span>
                                            </div>
                                            <div class="flex items-center justify-between gap-4 rounded-lg bg-slate-50 px-3 py-2">
                                                <span>Kelas</span>
                                                <span class="font-semibold text-slate-900">{{ number_format($year->classrooms_count, 0, ',', '.') }}</span>
                                            </div>
                                            <div class="flex items-center justify-between gap-4 rounded-lg bg-slate-50 px-3 py-2">
                                                <span>Siswa/Jadwal</span>
                                                <span class="font-semibold text-slate-900">{{ number_format($year->students_count + $year->academic_schedules_count, 0, ',', '.') }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5">
                                        @if ($canManage)
                                            <div class="flex flex-col items-end gap-3">
                                                @if (! $year->is_active)
                                                    <button
                                                        type="button"
                                                        wire:click="activateYear('{{ $year->id }}')"
                                                        class="inline-flex h-9 items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 px-3 text-xs font-semibold text-emerald-800 transition hover:border-emerald-300 hover:bg-emerald-100"
                                                    >
                                                        Aktifkan
                                                    </button>
                                                @endif

                                                <x-admin.record-actions>
                                                    <x-admin.record-action
                                                        icon="edit"
                                                        label="Edit"
                                                        wire:click="openEditYearModal('{{ $year->id }}')"
                                                        title="Edit tahun ajaran"
                                                        aria-label="Edit tahun ajaran {{ $year->name }}"
                                                    />
                                                    <x-admin.record-action
                                                        variant="danger"
                                                        icon="trash"
                                                        label="Hapus"
                                                        wire:click="confirmDeleteYear('{{ $year->id }}')"
                                                        title="Hapus tahun ajaran"
                                                        aria-label="Hapus tahun ajaran {{ $year->name }}"
                                                    />
                                                </x-admin.record-actions>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center">
                                        <div class="mx-auto max-w-sm">
                                            <h4 class="text-base font-semibold text-slate-900">Belum ada tahun ajaran</h4>
                                            <p class="mt-2 text-sm text-slate-500">Tambah tahun ajaran lewat popup agar periode akademik langsung disiapkan.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-4 border-t border-slate-200 px-6 py-4 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                    <p>
                        Menampilkan {{ $years->firstItem() ?? 0 }}-{{ $years->lastItem() ?? 0 }}
                        dari {{ number_format($years->total(), 0, ',', '.') }} data
                    </p>

                    {{ $years->links() }}
                </div>
            </div>

            <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                <x-admin.table-skeleton rows="5" columns="4" class="shadow-none" />
            </div>
        </div>
    </section>

    @if ($showYearFormModal)
        <x-admin.modal-shell
            :title="$this->formModalTitle()"
            :description="$this->formModalDescription()"
            maxWidth="3xl"
            target="{{ $saveLoadingTarget }}"
            :message="$this->formSubmitLoadingLabel()"
            closeAction="closeYearFormModal"
        >
            <form wire:submit="saveYear" class="space-y-6">
                @if ($editingYearId && $modalYearLabel)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <p class="text-sm font-semibold text-slate-900">{{ $modalYearLabel }}</p>
                        @if ($modalYearMeta !== '')
                            <p class="mt-1 text-sm text-slate-500">{{ $modalYearMeta }}</p>
                        @endif
                    </div>
                @endif

                <div class="grid gap-5 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label for="year-institution" class="mb-2 block text-sm font-medium text-slate-700">Siapkan Periode Untuk Instansi *</label>
                        <select id="year-institution" wire:model.live="yearForm.institution_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Pilih instansi</option>
                            @foreach ($institutions as $institution)
                                <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                            @endforeach
                        </select>
                        @error('yearForm.institution_id') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="year-name" class="mb-2 block text-sm font-medium text-slate-700">Tahun Ajaran *</label>
                        <input id="year-name" wire:model="yearForm.name" type="text" placeholder="2027/2028" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('yearForm.name') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="year-active" class="mb-2 block text-sm font-medium text-slate-700">Status</label>
                        <label class="flex min-h-[42px] items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                            <input id="year-active" wire:model.live="yearForm.is_active" type="checkbox" class="mt-1 rounded border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-500">
                            <span>
                                <span class="block text-sm font-medium text-slate-900">Aktif untuk input dan persiapan</span>
                                <span class="mt-1 block text-xs text-slate-500">Boleh ada lebih dari satu tahun ajaran aktif untuk kebutuhan persiapan tahun berikutnya.</span>
                            </span>
                        </label>
                        @error('yearForm.is_active') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="year-start" class="mb-2 block text-sm font-medium text-slate-700">Mulai *</label>
                        <input id="year-start" wire:model="yearForm.start_date" type="date" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('yearForm.start_date') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="year-end" class="mb-2 block text-sm font-medium text-slate-700">Selesai *</label>
                        <input id="year-end" wire:model="yearForm.end_date" type="date" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('yearForm.end_date') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                    Status aktif tidak menonaktifkan tahun ajaran lain. Periode operasional tetap dikendalikan dari status periode akademik.
                </div>

                <div class="flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-end">
                    <button
                        type="button"
                        wire:click="closeYearFormModal"
                        class="inline-flex items-center justify-center rounded-2xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Batal
                    </button>

                    <x-admin.loading-button target="{{ $saveLoadingTarget }}" :loading="$this->formSubmitLoadingLabel()">
                        {{ $this->formSubmitLabel() }}
                    </x-admin.loading-button>
                </div>
            </form>
        </x-admin.modal-shell>
    @endif

    @if ($showYearDeleteModal)
        <x-admin.modal-shell
            title="Konfirmasi Hapus Tahun Ajaran"
            target="{{ $deleteLoadingTarget }}"
            message="Memeriksa dan menghapus tahun ajaran..."
            closeAction="cancelDeleteYear"
            maxWidth="xl"
        >
            <div class="space-y-5">
                <div>
                    <p class="text-sm font-medium text-slate-900">{{ $deleteYearLabel }}</p>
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

                @error('yearDelete')
                    <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        {{ $message }}
                    </div>
                @enderror

                <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-5">
                    <button
                        type="button"
                        wire:click="cancelDeleteYear"
                        class="inline-flex items-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Tutup
                    </button>

                    @if ($deleteResolution['can_delete'] ?? false)
                        <x-admin.loading-button
                            type="button"
                            variant="danger"
                            target="{{ $deleteLoadingTarget }}"
                            loading="Menghapus tahun ajaran..."
                            wire:click="deleteYear"
                        >
                            Hapus Permanen
                        </x-admin.loading-button>
                    @endif
                </div>
            </div>
        </x-admin.modal-shell>
    @endif
</div>
