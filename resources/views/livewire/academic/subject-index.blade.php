<div class="space-y-6">
    @if ($bannerMessage !== '')
        <section class="rounded-2xl border px-5 py-4 text-sm shadow-sm {{ $bannerStyle === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' }}">
            {{ $bannerMessage }}
        </section>
    @endif

    <section class="grid grid-cols-2 gap-3 xl:grid-cols-5">
        <x-admin.stat-card label="Mapel" :value="number_format($stats['total'])" />
        <x-admin.stat-card label="Aktif" :value="number_format($stats['active'])" tone="emerald" />
        <x-admin.stat-card label="Penawaran" :value="number_format($stats['offerings'])" tone="blue" />
        <x-admin.stat-card label="Kurikulum" :value="number_format($stats['curriculums'])" />
        <x-admin.stat-card label="Default JP" :value="number_format($stats['weekly_hours'])" tone="amber" />
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <div class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">
                    Mata Pelajaran
                </div>
                <h3 class="mt-4 text-lg font-semibold text-slate-900">Master mapel dan penawaran kurikulum</h3>
                <p class="mt-1 max-w-3xl text-sm text-slate-500">PRD v2 memisahkan master mapel dari penawaran. Jadwal kelas hanya bisa memilih mapel yang punya penawaran sesuai kurikulum, tingkat, jurusan, dan periode kelas.</p>
            </div>

            @if ($canManage)
                <div class="flex flex-col gap-2 sm:flex-row">
                    <button
                        type="button"
                        wire:click="openCreateSubjectModal"
                        class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800"
                    >
                        Tambah Mata Pelajaran
                    </button>
                    <button
                        type="button"
                        wire:click="openCreateOfferingModal"
                        class="inline-flex items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-100"
                    >
                        Tambah Penawaran
                    </button>
                </div>
            @endif
        </div>

        <div class="mt-5 rounded-2xl border border-blue-200 bg-blue-50 px-4 py-4 text-sm text-blue-900">
            Banner periode aktif wajib dibaca dari sini: jika kelas memakai Kurikulum Merdeka, penawaran K13 tidak ikut muncul di form jadwal. Buat offering baru atau override periode jika ada pergantian kurikulum di tengah tahun.
        </div>

        @if ($canManage && $tab === 'offerings')
            <form wire:submit="copyOfferings" class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <p class="text-sm font-semibold text-slate-900">Salin penawaran antar kurikulum</p>
                        <p class="mt-1 text-sm text-slate-500">Gunakan untuk migrasi cepat saat kurikulum berganti. Hanya template penawaran semua periode yang disalin.</p>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-3 lg:w-[42rem]">
                        <select wire:model="copyOfferingForm.source_curriculum_id" class="rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Kurikulum sumber</option>
                            @foreach (($fieldOptions['curriculum_id'] ?? collect()) as $curriculum)
                                <option value="{{ $curriculum->id }}">{{ $curriculum->name }}</option>
                            @endforeach
                        </select>
                        <select wire:model="copyOfferingForm.target_curriculum_id" class="rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Kurikulum tujuan</option>
                            @foreach (($fieldOptions['curriculum_id'] ?? collect()) as $curriculum)
                                <option value="{{ $curriculum->id }}">{{ $curriculum->name }}</option>
                            @endforeach
                        </select>
                        <x-admin.loading-button target="copyOfferings" type="submit" variant="secondary">Salin Offering</x-admin.loading-button>
                    </div>
                </div>
                @error('copyOfferingForm.source_curriculum_id') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                @error('copyOfferingForm.target_curriculum_id') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </form>
        @endif

        <div class="mt-5 grid gap-3 md:grid-cols-2">
            @foreach ($tabs as $key => $label)
                <button
                    type="button"
                    wire:click="setTab('{{ $key }}')"
                    class="{{ $tab === $key ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50' }} rounded-2xl border px-4 py-4 text-left transition"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold">{{ $label }}</p>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ $key === 'subjects' ? 'Master kanonik: kode, nama, kategori, dan instansi.' : 'Kurikulum, tingkat, jurusan, periode, dan JP/minggu.' }}
                            </p>
                        </div>

                        @if ($tab === $key)
                            <span class="rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-emerald-700">Aktif</span>
                        @endif
                    </div>
                </button>
            @endforeach
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">{{ $tab === 'subjects' ? 'Daftar Mata Pelajaran' : 'Daftar Penawaran Mapel' }}</h3>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $tab === 'subjects' ? 'Master mapel belum menentukan JP per kelas. JP final dibaca dari penawaran.' : 'Penawaran inilah yang dipakai untuk auto-generate pengampu dan pilihan mapel pada jadwal kelas.' }}
                </p>
            </div>

            <x-admin.filter-toolbar>
                <x-slot:search>
                    <x-admin.search-input
                        id="academic-subject-search"
                        label="{{ $tab === 'subjects' ? 'Cari mata pelajaran' : 'Cari penawaran' }}"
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

                    @if ($tab === 'offerings')
                        <div>
                            <label for="academic-subject-curriculum" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Kurikulum</label>
                            <select id="academic-subject-curriculum" wire:model.live="curriculumFilter" class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Semua kurikulum</option>
                                @foreach ($curriculums as $curriculum)
                                    <option value="{{ $curriculum->id }}">{{ $curriculum->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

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

                    @if ($tab === 'offerings')
                        <div>
                            <label for="academic-subject-period" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Periode</label>
                            <select id="academic-subject-period" wire:model.live="periodFilter" class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Semua periode</option>
                                @foreach ($academicPeriods as $period)
                                    <option value="{{ $period->id }}">{{ $period->code }} · {{ $period->institution?->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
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
                @if ($tab === 'subjects')
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Mata Pelajaran</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Kategori</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Instansi</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Cakupan Default</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Default JP</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Penawaran</th>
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
                                            @if ($subject->description)
                                                <div class="mt-2 max-w-xs text-xs text-slate-500">{{ $subject->description }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-slate-600">{{ $categoryOptions[$subject->category] ?? $subject->category }}</td>
                                        <td class="px-6 py-4 text-slate-600">{{ $subject->institution?->name ?? '-' }}</td>
                                        <td class="px-6 py-4 text-slate-600">
                                            <div>{{ $subject->gradeLevel?->name ?? 'Semua tingkat' }}</div>
                                            <div class="mt-1 text-xs text-slate-500">{{ $subject->major?->name ?? 'Semua jurusan' }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-slate-600">{{ number_format($subject->weekly_hours) }}</td>
                                        <td class="px-6 py-4 text-slate-600">{{ number_format($subject->offerings_count) }}</td>
                                        <td class="px-6 py-4">
                                            @if ($canManage)
                                                <x-admin.toggle
                                                    :checked="$subject->is_active"
                                                    on-label="Aktif"
                                                    off-label="Nonaktif"
                                                    wire:change="toggleSubjectStatus('{{ $subject->id }}')"
                                                    wire:loading.attr="disabled"
                                                    wire:target="toggleSubjectStatus"
                                                />
                                            @else
                                                <x-admin.toggle
                                                    :checked="$subject->is_active"
                                                    on-label="Aktif"
                                                    off-label="Nonaktif"
                                                    disabled
                                                />
                                            @endif
                                        </td>
                                        @if ($canManage)
                                            <td class="px-6 py-4">
                                                <div class="flex justify-start">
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

                    @if ($subjectRows)
                        <div class="flex flex-col gap-4 border-t border-slate-200 px-6 py-4 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                            <p>
                                Menampilkan {{ $subjectRows->firstItem() ?? 0 }}-{{ $subjectRows->lastItem() ?? 0 }}
                                dari {{ number_format($subjectRows->total(), 0, ',', '.') }} mata pelajaran
                            </p>

                            {{ $subjectRows->links() }}
                        </div>
                    @endif
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Mapel</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Kurikulum</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Tingkat/Jurusan</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Periode</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">JP/Minggu</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                                    @if ($canManage)
                                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($offeringRows as $offering)
                                    <tr wire:key="subject-offering-row-{{ $offering->id }}">
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-slate-900">{{ $offering->subject?->name }}</div>
                                            <div class="mt-1 text-xs text-slate-500">{{ $offering->subject?->code }} · {{ $offering->subject?->institution?->name }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-slate-600">{{ $offering->curriculum?->name ?? '-' }}</td>
                                        <td class="px-6 py-4 text-slate-600">
                                            <div>{{ $offering->gradeLevel?->name ?? '-' }}</div>
                                            <div class="mt-1 text-xs text-slate-500">{{ $offering->major?->name ?? 'Semua jurusan' }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-slate-600">
                                            @if ($offering->academicPeriod)
                                                <div>{{ $offering->academicPeriod->code }}</div>
                                                <div class="mt-1 text-xs text-slate-500">Override periode</div>
                                            @else
                                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">Semua periode</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-slate-600">{{ number_format($offering->weekly_jp) }}</td>
                                        <td class="px-6 py-4">
                                            @if ($canManage)
                                                <x-admin.toggle
                                                    :checked="$offering->is_active"
                                                    on-label="Aktif"
                                                    off-label="Nonaktif"
                                                    wire:change="toggleOfferingStatus('{{ $offering->id }}')"
                                                    wire:loading.attr="disabled"
                                                    wire:target="toggleOfferingStatus"
                                                />
                                            @else
                                                <x-admin.toggle
                                                    :checked="$offering->is_active"
                                                    on-label="Aktif"
                                                    off-label="Nonaktif"
                                                    disabled
                                                />
                                            @endif
                                        </td>
                                        @if ($canManage)
                                            <td class="px-6 py-4">
                                                <div class="flex justify-start">
                                                    <x-admin.record-actions>
                                                        <x-admin.record-action
                                                            icon="edit"
                                                            label="Edit"
                                                            wire:click="openEditOfferingModal('{{ $offering->id }}')"
                                                            title="Edit penawaran"
                                                            aria-label="Edit penawaran {{ $offering->subject?->name }}"
                                                        />
                                                    </x-admin.record-actions>
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $canManage ? 7 : 6 }}" class="px-6 py-12 text-center">
                                            <div class="mx-auto max-w-sm">
                                                <h4 class="text-base font-semibold text-slate-900">Belum ada penawaran mapel</h4>
                                                <p class="mt-2 text-sm text-slate-500">Tambahkan offering agar mapel muncul saat membuat pengampu dan jadwal kelas.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($offeringRows)
                        <div class="flex flex-col gap-4 border-t border-slate-200 px-6 py-4 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                            <p>
                                Menampilkan {{ $offeringRows->firstItem() ?? 0 }}-{{ $offeringRows->lastItem() ?? 0 }}
                                dari {{ number_format($offeringRows->total(), 0, ',', '.') }} penawaran
                            </p>

                            {{ $offeringRows->links() }}
                        </div>
                    @endif
                @endif
            </div>

            <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                <x-admin.table-skeleton rows="6" :columns="$tab === 'subjects' ? ($canManage ? 8 : 7) : ($canManage ? 7 : 6)" class="shadow-none" />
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
                        <label for="subject-institution" class="mb-2 block text-sm font-medium text-slate-700">Instansi *</label>
                        <select id="subject-institution" wire:model="subjectForm.institution_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Pilih instansi</option>
                            @foreach (($fieldOptions['institution_id'] ?? collect()) as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}{{ ! $option->is_active ? ' (nonaktif)' : '' }}</option>
                            @endforeach
                        </select>
                        @error('subjectForm.institution_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subject-category" class="mb-2 block text-sm font-medium text-slate-700">Kategori *</label>
                        <select id="subject-category" wire:model="subjectForm.category" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @foreach ($categoryOptions as $categoryValue => $categoryLabel)
                                <option value="{{ $categoryValue }}">{{ $categoryLabel }}</option>
                            @endforeach
                        </select>
                        @error('subjectForm.category')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subject-code" class="mb-2 block text-sm font-medium text-slate-700">Kode Mata Pelajaran *</label>
                        <input id="subject-code" type="text" wire:model="subjectForm.code" placeholder="Contoh: MTK" class="block w-full rounded-xl border-slate-300 text-sm uppercase shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('subjectForm.code')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subject-name" class="mb-2 block text-sm font-medium text-slate-700">Nama Mata Pelajaran *</label>
                        <input id="subject-name" type="text" wire:model="subjectForm.name" placeholder="Contoh: Matematika" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('subjectForm.name')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subject-grade-level" class="mb-2 block text-sm font-medium text-slate-700">Tingkat Default</label>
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
                        <label for="subject-major" class="mb-2 block text-sm font-medium text-slate-700">Jurusan Default</label>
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
                        <label for="subject-weekly-hours" class="mb-2 block text-sm font-medium text-slate-700">Default JP</label>
                        <input id="subject-weekly-hours" type="number" min="0" max="60" wire:model="subjectForm.weekly_hours" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('subjectForm.weekly_hours')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subject-sort-order" class="mb-2 block text-sm font-medium text-slate-700">Urutan Tampil</label>
                        <input id="subject-sort-order" type="number" min="0" wire:model="subjectForm.sort_order" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('subjectForm.sort_order')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="subject-description" class="mb-2 block text-sm font-medium text-slate-700">Deskripsi</label>
                        <textarea id="subject-description" rows="3" wire:model="subjectForm.description" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                        @error('subjectForm.description')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                            <input type="checkbox" wire:model="subjectForm.is_active" class="mt-1 rounded border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-500">
                            <span>
                                <span class="block text-sm font-medium text-slate-900">Status Aktif</span>
                                <span class="mt-1 block text-xs text-slate-500">Nonaktifkan jika master mapel tidak boleh dipakai untuk penawaran baru.</span>
                            </span>
                        </label>
                    </div>
                </div>

                <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                    Default tingkat, jurusan, dan JP hanya membantu pengisian awal. Jadwal final tetap membaca dari penawaran kurikulum.
                </div>

                <div class="flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-end">
                    <button type="button" wire:click="closeFormModal" class="inline-flex items-center justify-center rounded-2xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">Batal</button>
                    <x-admin.loading-button target="saveSubject" :loading="$this->formSubmitLoadingLabel()">
                        {{ $this->formSubmitLabel() }}
                    </x-admin.loading-button>
                </div>
            </form>
        </x-admin.modal-shell>
    @endif

    @if ($showOfferingFormModal)
        <x-admin.modal-shell
            :show="true"
            :title="$this->offeringFormModalTitle()"
            description="Ikat mapel ke kurikulum, tingkat, jurusan, dan periode. Kosongkan periode untuk template semua periode pada kurikulum itu."
            maxWidth="3xl"
            target="saveOffering"
            :message="$this->offeringFormSubmitLoadingLabel()"
            closeAction="closeOfferingFormModal"
        >
            <form wire:submit="saveOffering" class="space-y-6">
                @if ($editingOfferingId && $modalOfferingLabel)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <p class="text-sm font-semibold text-slate-900">{{ $modalOfferingLabel }}</p>
                        @if ($modalOfferingMeta !== '')
                            <p class="mt-1 text-sm text-slate-500">{{ $modalOfferingMeta }}</p>
                        @endif
                    </div>
                @endif

                <div class="grid gap-5 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label for="offering-subject" class="mb-2 block text-sm font-medium text-slate-700">Mata Pelajaran *</label>
                        <select id="offering-subject" wire:model="offeringForm.subject_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Pilih mapel</option>
                            @foreach (($fieldOptions['subject_id'] ?? collect()) as $option)
                                <option value="{{ $option->id }}">{{ $option->name }} · {{ $option->code }} · {{ $option->institution?->name }}</option>
                            @endforeach
                        </select>
                        @error('offeringForm.subject_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="offering-curriculum" class="mb-2 block text-sm font-medium text-slate-700">Kurikulum *</label>
                        <select id="offering-curriculum" wire:model="offeringForm.curriculum_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Pilih kurikulum</option>
                            @foreach (($fieldOptions['curriculum_id'] ?? collect()) as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}</option>
                            @endforeach
                        </select>
                        @error('offeringForm.curriculum_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="offering-grade-level" class="mb-2 block text-sm font-medium text-slate-700">Tingkat *</label>
                        <select id="offering-grade-level" wire:model="offeringForm.grade_level_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Pilih tingkat</option>
                            @foreach (($fieldOptions['grade_level_id'] ?? collect()) as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}{{ ! $option->is_active ? ' (nonaktif)' : '' }}</option>
                            @endforeach
                        </select>
                        @error('offeringForm.grade_level_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="offering-major" class="mb-2 block text-sm font-medium text-slate-700">Jurusan</label>
                        <select id="offering-major" wire:model="offeringForm.major_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Semua jurusan</option>
                            @foreach (($fieldOptions['major_id'] ?? collect()) as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}{{ ! $option->is_active ? ' (nonaktif)' : '' }}</option>
                            @endforeach
                        </select>
                        @error('offeringForm.major_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="offering-period" class="mb-2 block text-sm font-medium text-slate-700">Periode</label>
                        <select id="offering-period" wire:model="offeringForm.academic_period_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Semua periode</option>
                            @foreach (($fieldOptions['academic_period_id'] ?? collect()) as $option)
                                <option value="{{ $option->id }}">{{ $option->code }} · {{ $option->institution?->name }}</option>
                            @endforeach
                        </select>
                        @error('offeringForm.academic_period_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="offering-weekly-jp" class="mb-2 block text-sm font-medium text-slate-700">JP per Minggu *</label>
                        <input id="offering-weekly-jp" type="number" min="1" max="60" wire:model="offeringForm.weekly_jp" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('offeringForm.weekly_jp')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                            <input type="checkbox" wire:model="offeringForm.is_active" class="mt-1 rounded border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-500">
                            <span>
                                <span class="block text-sm font-medium text-slate-900">Status Aktif</span>
                                <span class="mt-1 block text-xs text-slate-500">Nonaktifkan jika offering tidak boleh dipakai lagi untuk pengampu dan jadwal baru.</span>
                            </span>
                        </label>
                    </div>
                </div>

                <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    Offering dengan periode kosong berlaku sebagai template semua periode pada kurikulum tersebut. Offering khusus periode menang saat resolusi jadwal.
                </div>

                <div class="flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-end">
                    <button type="button" wire:click="closeOfferingFormModal" class="inline-flex items-center justify-center rounded-2xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">Batal</button>
                    <x-admin.loading-button target="saveOffering" :loading="$this->offeringFormSubmitLoadingLabel()">
                        {{ $this->offeringFormSubmitLabel() }}
                    </x-admin.loading-button>
                </div>
            </form>
        </x-admin.modal-shell>
    @endif
</div>
