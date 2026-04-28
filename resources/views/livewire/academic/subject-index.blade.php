<div class="space-y-6">
    @if ($bannerMessage !== '')
        <section class="rounded-2xl border px-5 py-4 text-sm shadow-sm {{ $bannerStyle === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' }}">
            {{ $bannerMessage }}
        </section>
    @endif

    <section class="grid grid-cols-2 gap-3 xl:grid-cols-5">
        <x-admin.stat-card label="Mapel" :value="number_format($stats['total'])" />
        <x-admin.stat-card label="Aktif" :value="number_format($stats['active'])" tone="emerald" />
        <x-admin.stat-card label="Total JP Aktif" :value="number_format($stats['weekly_hours'])" tone="blue" />
        <x-admin.stat-card label="Jadwal" :value="number_format($stats['schedules'])" />
        <x-admin.stat-card label="Tingkat" :value="number_format($stats['grade_levels'])" tone="amber" />
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <div class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">
                    Mata Pelajaran
                </div>
                <h3 class="mt-4 text-lg font-semibold text-slate-900">Master mapel untuk jadwal kelas</h3>
                <p class="mt-1 max-w-3xl text-sm text-slate-500">Kelola kode, nama, instansi, tingkat, jurusan, dan JP mapel. Data ini dipakai saat membuat jadwal pelajaran per kelas tahun ajaran.</p>
            </div>

            @if ($canManage)
                <button
                    type="button"
                    wire:click="openCreateSubjectModal"
                    class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800"
                >
                    Tambah Mata Pelajaran
                </button>
            @endif
        </div>

        <div class="mt-5 rounded-2xl border border-blue-200 bg-blue-50 px-4 py-4 text-sm text-blue-900">
            Mapel dengan tingkat atau jurusan kosong berlaku umum. Jika mapel tidak muncul saat membuat jadwal, cek kecocokan instansi, tingkat, dan jurusan kelas tahun ajaran.
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Daftar Mata Pelajaran</h3>
                <p class="mt-1 text-sm text-slate-500">Gunakan pencarian dan filter untuk memastikan mapel yang dibutuhkan jadwal sudah tersedia pada cakupan kelas yang tepat.</p>
            </div>

            <x-admin.filter-toolbar>
                <x-slot:search>
                    <x-admin.search-input
                        id="academic-subject-search"
                        label="Cari mata pelajaran"
                        placeholder="Cari nama atau kode mapel..."
                        wire:model.live.debounce.300ms="search"
                    />
                </x-slot:search>

                <x-slot:filters>
                    <div>
                        <label for="academic-subject-institution" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Instansi</label>
                        <select id="academic-subject-institution" wire:model.live="institutionFilter" class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Semua instansi</option>
                            @foreach ($institutions as $institution)
                                <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="academic-subject-grade" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Tingkat</label>
                        <select id="academic-subject-grade" wire:model.live="gradeLevelFilter" class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Semua tingkat</option>
                            @foreach ($gradeLevels as $gradeLevel)
                                <option value="{{ $gradeLevel->id }}">{{ $gradeLevel->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="academic-subject-major" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Jurusan</label>
                        <select id="academic-subject-major" wire:model.live="majorFilter" class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Semua jurusan</option>
                            @foreach ($majors as $major)
                                <option value="{{ $major->id }}">{{ $major->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </x-slot:filters>

                <x-slot:actions>
                    <div>
                        <label for="academic-subject-per-page" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Per halaman</label>
                        <select id="academic-subject-per-page" wire:model.live="perPage" class="block h-10 w-full rounded-xl border-slate-300 bg-white text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @foreach ($this->perPageOptions() as $option)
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
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Mata Pelajaran</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Instansi</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Tingkat</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Jurusan</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">JP</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Jadwal</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                                @if ($canManage)
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($subjectRows as $subject)
                                <tr wire:key="academic-subject-row-{{ $subject->id }}">
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-slate-900">{{ $subject->name }}</div>
                                        <div class="mt-1 text-xs text-slate-500">{{ $subject->code }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-slate-600">{{ $subject->institution?->name ?? 'Semua instansi' }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ $subject->gradeLevel?->name ?? 'Semua tingkat' }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ $subject->major?->name ?? 'Semua jurusan' }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ number_format($subject->weekly_hours) }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ number_format($subject->schedules_count) }}</td>
                                    <td class="px-6 py-4">
                                        <x-admin.status-badge :tone="$subject->is_active ? 'success' : 'warning'">
                                            {{ $subject->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </x-admin.status-badge>
                                    </td>
                                    @if ($canManage)
                                        <td class="px-6 py-4">
                                            <div class="flex flex-wrap items-center gap-3">
                                                <x-admin.toggle
                                                    :checked="$subject->is_active"
                                                    on-label="Aktif"
                                                    off-label="Nonaktif"
                                                    wire:change="toggleSubjectStatus('{{ $subject->id }}')"
                                                    wire:loading.attr="disabled"
                                                    wire:target="toggleSubjectStatus"
                                                />

                                                <x-admin.record-actions>
                                                    <x-admin.record-action
                                                        icon="edit"
                                                        label="Edit"
                                                        wire:click="openEditSubjectModal('{{ $subject->id }}')"
                                                        title="Edit mata pelajaran"
                                                        aria-label="Edit mata pelajaran {{ $subject->name }}"
                                                    />
                                                </x-admin.record-actions>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canManage ? 8 : 7 }}" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada mata pelajaran untuk filter ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-4 border-t border-slate-200 px-6 py-4 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                    <p>
                        Menampilkan {{ $subjectRows->firstItem() ?? 0 }}-{{ $subjectRows->lastItem() ?? 0 }}
                        dari {{ number_format($subjectRows->total(), 0, ',', '.') }} mata pelajaran
                    </p>

                    {{ $subjectRows->links() }}
                </div>
            </div>

            <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                <x-admin.table-skeleton rows="6" :columns="$canManage ? 8 : 7" class="shadow-none" />
            </div>
        </div>
    </section>

    @if ($showFormModal)
        <x-admin.modal-shell
            :show="true"
            :title="$this->formModalTitle()"
            :description="$this->formModalDescription()"
            maxWidth="3xl"
            target="saveSubject"
            :message="$this->formSubmitLoadingLabel()"
            closeAction="closeFormModal"
        >
            <form wire:submit="saveSubject" class="space-y-6">
                @if ($editingSubjectId && $modalSubjectLabel)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <p class="text-sm font-semibold text-slate-900">{{ $modalSubjectLabel }}</p>
                        @if ($modalSubjectMeta !== '')
                            <p class="mt-1 text-sm text-slate-500">{{ $modalSubjectMeta }}</p>
                        @endif
                    </div>
                @endif

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label for="subject-institution" class="mb-2 block text-sm font-medium text-slate-700">Instansi</label>
                        <select id="subject-institution" wire:model="subjectForm.institution_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Semua instansi</option>
                            @foreach (($fieldOptions['institution_id'] ?? collect()) as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}{{ ! $option->is_active ? ' (nonaktif)' : '' }}</option>
                            @endforeach
                        </select>
                        @error('subjectForm.institution_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subject-grade-level" class="mb-2 block text-sm font-medium text-slate-700">Tingkat</label>
                        <select id="subject-grade-level" wire:model="subjectForm.grade_level_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Semua tingkat</option>
                            @foreach (($fieldOptions['grade_level_id'] ?? collect()) as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}{{ ! $option->is_active ? ' (nonaktif)' : '' }}</option>
                            @endforeach
                        </select>
                        @error('subjectForm.grade_level_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subject-major" class="mb-2 block text-sm font-medium text-slate-700">Jurusan</label>
                        <select id="subject-major" wire:model="subjectForm.major_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Semua jurusan</option>
                            @foreach (($fieldOptions['major_id'] ?? collect()) as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}{{ ! $option->is_active ? ' (nonaktif)' : '' }}</option>
                            @endforeach
                        </select>
                        @error('subjectForm.major_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subject-sort-order" class="mb-2 block text-sm font-medium text-slate-700">Urutan Tampil</label>
                        <input
                            id="subject-sort-order"
                            type="number"
                            min="0"
                            wire:model="subjectForm.sort_order"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('subjectForm.sort_order')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subject-code" class="mb-2 block text-sm font-medium text-slate-700">Kode Mata Pelajaran *</label>
                        <input
                            id="subject-code"
                            type="text"
                            wire:model="subjectForm.code"
                            placeholder="Contoh: MTK"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm uppercase focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('subjectForm.code')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subject-name" class="mb-2 block text-sm font-medium text-slate-700">Nama Mata Pelajaran *</label>
                        <input
                            id="subject-name"
                            type="text"
                            wire:model="subjectForm.name"
                            placeholder="Contoh: Matematika"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('subjectForm.name')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subject-weekly-hours" class="mb-2 block text-sm font-medium text-slate-700">Jumlah JP</label>
                        <input
                            id="subject-weekly-hours"
                            type="number"
                            min="0"
                            max="60"
                            wire:model="subjectForm.weekly_hours"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('subjectForm.weekly_hours')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                            <input
                                type="checkbox"
                                wire:model="subjectForm.is_active"
                                class="mt-1 rounded border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-500"
                            >
                            <span>
                                <span class="block text-sm font-medium text-slate-900">Status Aktif</span>
                                <span class="mt-1 block text-xs text-slate-500">Nonaktifkan jika mapel tidak boleh dipakai lagi untuk jadwal baru, tetapi histori jadwal lama tetap dipertahankan.</span>
                            </span>
                        </label>
                        @error('subjectForm.is_active')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                    Jika tingkat atau jurusan dikosongkan, mapel akan tersedia untuk semua tingkat atau semua jurusan yang cocok pada instansi tersebut.
                </div>

                <div class="flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-end">
                    <button
                        type="button"
                        wire:click="closeFormModal"
                        class="inline-flex items-center justify-center rounded-2xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Batal
                    </button>

                    <x-admin.loading-button target="saveSubject" :loading="$this->formSubmitLoadingLabel()">
                        {{ $this->formSubmitLabel() }}
                    </x-admin.loading-button>
                </div>
            </form>
        </x-admin.modal-shell>
    @endif
</div>
