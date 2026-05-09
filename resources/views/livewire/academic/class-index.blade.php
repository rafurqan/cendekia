<div class="space-y-6">
    @if ($bannerMessage !== '')
        <section class="rounded-2xl border px-5 py-4 text-sm shadow-sm {{ $bannerStyle === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' }}">
            {{ $bannerMessage }}
        </section>
    @endif

    @if ($tab === 'templates')
        <section class="grid grid-cols-2 gap-3 xl:grid-cols-5">
            <x-admin.stat-card label="Master Kelas" :value="number_format($stats['total'])" />
            <x-admin.stat-card label="Instansi" :value="number_format($stats['institutions'])" tone="emerald" />
            <x-admin.stat-card label="Tingkat" :value="number_format($stats['grade_levels'])" tone="blue" />
            <x-admin.stat-card label="Aktif" :value="number_format($stats['active'])" />
            <x-admin.stat-card label="Dipakai" :value="number_format($stats['used'])" tone="amber" />
        </section>
    @else
        <section class="grid grid-cols-2 gap-3 xl:grid-cols-5">
            <x-admin.stat-card label="Kelas" :value="number_format($stats['total'])" />
            <x-admin.stat-card label="Aktif" :value="number_format($stats['active'])" tone="emerald" />
            <x-admin.stat-card label="Siswa" :value="number_format($stats['students'])" tone="blue" />
            <x-admin.stat-card label="Jadwal" :value="number_format($stats['schedules'])" />
            <x-admin.stat-card label="Instansi" :value="number_format($stats['institutions'])" />
        </section>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <div class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold uppercase tracking-[0.16em] text-slate-600">
                    Struktur Kelas Akademik
                </div>
                <h3 class="mt-4 text-lg font-semibold text-slate-900">Pilih mode kerja kelas</h3>
                <p class="mt-1 max-w-3xl text-sm text-slate-500">Mulai dari master kelas per instansi, lalu turun ke kelas operasional per tahun ajaran yang dibentuk dari master tersebut.</p>
            </div>
        </div>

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
                                {{ $key === 'templates' ? 'Kelola nama kelas, kode, tingkat, jurusan, dan status per instansi.' : 'Bentuk kelas operasional dari master, lalu atur statusnya per tahun ajaran.' }}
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

    @if ($tab === 'templates')
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">
                        Master Kelas
                    </div>
                    <h3 class="mt-4 text-lg font-semibold text-slate-900">Master kelas per instansi</h3>
                    <p class="mt-1 max-w-3xl text-sm text-slate-500">Nama seperti <span class="font-medium">7A</span> atau <span class="font-medium">10 IPA 1</span> dikelola di sini dulu. Setelah itu baru dibentuk kelas aktif untuk tahun ajaran tertentu.</p>
                </div>

                @if ($canManage)
                    <button
                        type="button"
                        wire:click="openCreateTemplateModal"
                        class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800"
                    >
                        Tambah Master Kelas
                    </button>
                @endif
            </div>

            <div class="mt-5 rounded-2xl border border-blue-200 bg-blue-50 px-4 py-4 text-sm text-blue-900">
                Saran alur: buat master kelas per instansi di sini dulu, lalu pada langkah berikutnya bentuk <span class="font-semibold">kelas tahun ajaran</span> dari master yang sudah siap.
            </div>

            <x-admin.excel-actions
                class="mt-5"
                title="Import/export master kelas"
                description="Import Excel memakai kombinasi kode instansi dan kode master kelas sebagai kunci update."
                :template-href="route('academic.classes.excel.template', ['type' => 'templates'])"
                :export-href="route('academic.classes.excel.export', ['type' => 'templates'])"
                :import-action="route('academic.classes.excel.import', ['type' => 'templates'])"
                input-id="classroom-templates-excel-import"
                :can-import="$canManage"
            />
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <x-admin.filter-toolbar margin-class="mt-0">
                    <x-slot:search>
                        <x-admin.search-input
                            id="academic-class-search"
                            label="Cari master kelas"
                            placeholder="Cari nama atau kode"
                            wire:model.live.debounce.300ms="search"
                        />
                    </x-slot:search>

                    <x-slot:filters>
                        <div>
                            <label for="academic-class-template-institution" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Instansi</label>
                            <select id="academic-class-template-institution" wire:model.live="institutionFilter" class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Semua instansi</option>
                                @foreach ($institutions as $institution)
                                    <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="academic-class-template-grade" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Tingkat</label>
                            <select id="academic-class-template-grade" wire:model.live="gradeLevelFilter" class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Semua tingkat</option>
                                @foreach ($gradeLevels as $gradeLevel)
                                    <option value="{{ $gradeLevel->id }}">{{ $gradeLevel->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="academic-class-template-major" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Jurusan</label>
                            <select id="academic-class-template-major" wire:model.live="majorFilter" class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Semua jurusan</option>
                                @foreach ($majors as $major)
                                    <option value="{{ $major->id }}">{{ $major->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </x-slot:filters>

                    <x-slot:actions>
                        <div>
                            <label for="academic-class-per-page" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Per halaman</label>
                            <select id="academic-class-per-page" wire:model.live="perPage" class="block h-10 w-full rounded-xl border-slate-300 bg-white text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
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
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Master Kelas</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Instansi</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Tingkat</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Jurusan</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Dipakai</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                                    @if ($canManage)
                                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($templateRows as $template)
                                    <tr>
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-slate-900">{{ $template->name }}</div>
                                            <div class="mt-1 text-xs text-slate-500">{{ $template->code }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-slate-600">{{ $template->institution?->name ?? '-' }}</td>
                                        <td class="px-6 py-4 text-slate-600">{{ $template->gradeLevel?->name ?? '-' }}</td>
                                        <td class="px-6 py-4 text-slate-600">{{ $template->major?->name ?? 'Umum' }}</td>
                                        <td class="px-6 py-4 text-slate-600">
                                            <div>{{ number_format($template->classrooms_count) }} kelas</div>
                                            <div class="mt-1 text-xs text-slate-500">{{ number_format($template->active_instances_count) }} aktif saat ini</div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <x-admin.status-badge :tone="$template->is_active ? 'success' : 'warning'">
                                                {{ $template->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </x-admin.status-badge>
                                        </td>
                                        @if ($canManage)
                                            <td class="px-6 py-4">
                                                <div class="flex flex-wrap items-center gap-3">
                                                    <x-admin.toggle
                                                        :checked="$template->is_active"
                                                        on-label="Aktif"
                                                        off-label="Nonaktif"
                                                        wire:change="toggleTemplateStatus('{{ $template->id }}')"
                                                        wire:loading.attr="disabled"
                                                        wire:target="toggleTemplateStatus"
                                                    />

                                                    <x-admin.record-actions>
                                                        <x-admin.record-action
                                                            icon="edit"
                                                            label="Edit"
                                                            wire:click="openEditTemplateModal('{{ $template->id }}')"
                                                            title="Edit master kelas"
                                                            aria-label="Edit master kelas {{ $template->name }}"
                                                        />
                                                        <x-admin.record-action
                                                            variant="danger"
                                                            icon="trash"
                                                            label="Hapus"
                                                            wire:click="confirmDeleteTemplate('{{ $template->id }}')"
                                                            title="Hapus master kelas"
                                                            aria-label="Hapus master kelas {{ $template->name }}"
                                                        />
                                                    </x-admin.record-actions>
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $canManage ? 7 : 6 }}" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada master kelas untuk filter ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($templateRows)
                        <div class="flex flex-col gap-4 border-t border-slate-200 px-6 py-4 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                            <p>
                                Menampilkan {{ $templateRows->firstItem() ?? 0 }}-{{ $templateRows->lastItem() ?? 0 }}
                                dari {{ number_format($templateRows->total(), 0, ',', '.') }} master kelas
                            </p>

                            {{ $templateRows->links() }}
                        </div>
                    @endif
                </div>

                <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                    <x-admin.table-skeleton rows="6" :columns="$canManage ? 7 : 6" class="shadow-none" />
                </div>
            </div>
        </section>
    @else
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-amber-700">
                        Kelas Tahun Ajaran
                    </div>
                    <h3 class="mt-4 text-lg font-semibold text-slate-900">Kelas operasional per tahun ajaran</h3>
                    <p class="mt-1 max-w-3xl text-sm text-slate-500">Pilih master kelas, bentuk kelas untuk tahun ajaran tertentu, lalu kelola status operasionalnya dari sini.</p>
                </div>

                @if ($canManage)
                    <button
                        type="button"
                        wire:click="openCreateInstanceModal"
                        class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800"
                    >
                        Tambah Kelas Tahun Ajaran
                    </button>
                @endif
            </div>

            <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-900">
                Alur aman: bentuk kelas operasional dari <span class="font-semibold">master kelas instansi</span>, lalu jadwal dan penempatan siswa menempel ke kelas tahun ajaran ini.
            </div>

            <x-admin.excel-actions
                class="mt-5"
                title="Import/export kelas tahun ajaran"
                description="Import Excel memakai master kelas dan tahun ajaran sebagai kunci update kelas operasional."
                :template-href="route('academic.classes.excel.template', ['type' => 'instances'])"
                :export-href="route('academic.classes.excel.export', ['type' => 'instances'])"
                :import-action="route('academic.classes.excel.import', ['type' => 'instances'])"
                input-id="classroom-instances-excel-import"
                :can-import="$canManage"
            />

            <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
                <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_260px_auto] lg:items-end">
                    <div>
                        <p class="text-sm font-semibold text-emerald-950">Penempatan siswa per kelas tahun ajaran</p>
                        <p class="mt-1 text-sm text-emerald-800">Pilih kelas aktif, lalu masukkan siswa ke kelas tersebut untuk tahun ajaran yang dipilih.</p>
                    </div>

                    <div>
                        <label for="assignment-shortcut-classroom" class="mb-2 block text-sm font-medium text-emerald-950">Kelas Tahun Ajaran</label>
                        <select id="assignment-shortcut-classroom" wire:model.live="assignmentShortcutClassroomId" class="block w-full rounded-xl border-emerald-200 bg-white text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Pilih kelas</option>
                            @foreach ($assignmentClassroomOptions as $classroomOption)
                                <option value="{{ $classroomOption->id }}">
                                    {{ $classroomOption->name }} · {{ $classroomOption->academicYear?->name ?? '-' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if ($assignmentShortcutClassroomId !== '')
                        <a href="{{ route('academic.classes.students', $assignmentShortcutClassroomId) }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800">
                            Atur Penempatan Siswa
                        </a>
                    @else
                        <button type="button" disabled class="inline-flex cursor-not-allowed items-center justify-center rounded-xl bg-emerald-200 px-4 py-2.5 text-sm font-semibold text-emerald-700">
                            Atur Penempatan Siswa
                        </button>
                    @endif
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <x-admin.filter-toolbar margin-class="mt-0">
                    <x-slot:search>
                        <x-admin.search-input
                            id="academic-class-instance-search"
                            label="Cari kelas tahun ajaran"
                            placeholder="Cari nama, kode, atau master kelas"
                            wire:model.live.debounce.300ms="search"
                        />
                    </x-slot:search>

                    <x-slot:filters>
                        <div>
                            <label for="academic-class-institution" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Instansi</label>
                            <select id="academic-class-institution" wire:model.live="institutionFilter" class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Semua instansi</option>
                                @foreach ($institutions as $institution)
                                    <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="academic-class-year" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Tahun Ajaran</label>
                            <select id="academic-class-year" wire:model.live="academicYearFilter" class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Semua tahun ajaran</option>
                                @foreach ($academicYears as $academicYear)
                                    <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="academic-class-instance-grade" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Tingkat</label>
                            <select id="academic-class-instance-grade" wire:model.live="gradeLevelFilter" class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Semua tingkat</option>
                                @foreach ($gradeLevels as $gradeLevel)
                                    <option value="{{ $gradeLevel->id }}">{{ $gradeLevel->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="academic-class-instance-major" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Jurusan</label>
                            <select id="academic-class-instance-major" wire:model.live="majorFilter" class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Semua jurusan</option>
                                @foreach ($majors as $major)
                                    <option value="{{ $major->id }}">{{ $major->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </x-slot:filters>

                    <x-slot:actions>
                        <div>
                            <label for="academic-class-instance-per-page" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Per halaman</label>
                            <select id="academic-class-instance-per-page" wire:model.live="perPage" class="block h-10 w-full rounded-xl border-slate-300 bg-white text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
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
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Kelas</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Instansi</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Master Kelas</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Tahun Ajaran</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Tingkat</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Jurusan</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Siswa</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Jadwal</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                                    @if ($canManage)
                                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($classroomRows as $classroom)
                                    <tr>
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-slate-900">{{ $classroom->name }}</div>
                                            <div class="mt-1 text-xs text-slate-500">{{ $classroom->code }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-slate-600">{{ $classroom->institution?->name ?? '-' }}</td>
                                        <td class="px-6 py-4 text-slate-600">
                                            <div>{{ $classroom->template?->name ?? $classroom->name }}</div>
                                            <div class="mt-1 text-xs text-slate-500">{{ $classroom->template?->code ?? $classroom->code }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-slate-600">{{ $classroom->academicYear?->name ?? '-' }}</td>
                                        <td class="px-6 py-4 text-slate-600">{{ $classroom->gradeLevel?->name ?? '-' }}</td>
                                        <td class="px-6 py-4 text-slate-600">{{ $classroom->major?->name ?? 'Umum' }}</td>
                                        <td class="px-6 py-4 text-slate-600">
                                            <div class="font-semibold text-slate-900">{{ number_format($classroom->students_count) }} siswa</div>
                                            <a href="{{ route('academic.classes.students', $classroom) }}" class="mt-1 inline-flex text-xs font-semibold text-blue-700 transition hover:text-blue-900">
                                                {{ $canManage ? 'Atur siswa' : 'Lihat siswa' }}
                                            </a>
                                        </td>
                                        <td class="px-6 py-4 text-slate-600">{{ number_format($classroom->schedules_count) }}</td>
                                        <td class="px-6 py-4">
                                            <x-admin.status-badge :tone="$classroom->is_active ? 'success' : 'warning'">
                                                {{ $classroom->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </x-admin.status-badge>
                                        </td>
                                        @if ($canManage)
                                            <td class="px-6 py-4">
                                                <div class="flex flex-wrap items-center gap-3">
                                                    <x-admin.toggle
                                                        :checked="$classroom->is_active"
                                                        on-label="Aktif"
                                                        off-label="Nonaktif"
                                                        wire:change="toggleInstanceStatus('{{ $classroom->id }}')"
                                                        wire:loading.attr="disabled"
                                                        wire:target="toggleInstanceStatus"
                                                    />

                                                    <a
                                                        href="{{ route('academic.classes.students', $classroom) }}"
                                                        class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium text-blue-700 transition hover:bg-blue-50"
                                                    >
                                                        Atur Siswa
                                                    </a>

                                                    <a
                                                        href="{{ route('academic.classes.show', $classroom) }}"
                                                        class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                                                    >
                                                        Detail
                                                    </a>

                                                    <a
                                                        href="{{ route('academic.schedules.index', ['institution' => $classroom->institution_id, 'year' => $classroom->academic_year_id, 'classroom' => $classroom->id, 'create' => 1]) }}"
                                                        class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium text-emerald-700 transition hover:bg-emerald-50"
                                                    >
                                                        Tambah Jadwal
                                                    </a>

                                                    <x-admin.record-actions>
                                                        <x-admin.record-action
                                                            icon="edit"
                                                            label="Edit"
                                                            wire:click="openEditInstanceModal('{{ $classroom->id }}')"
                                                            title="Edit kelas tahun ajaran"
                                                            aria-label="Edit kelas {{ $classroom->name }}"
                                                        />
                                                        <x-admin.record-action
                                                            variant="danger"
                                                            icon="trash"
                                                            label="Hapus"
                                                            wire:click="confirmDeleteInstance('{{ $classroom->id }}')"
                                                            title="Hapus kelas tahun ajaran"
                                                            aria-label="Hapus kelas {{ $classroom->name }}"
                                                        />
                                                    </x-admin.record-actions>
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $canManage ? 10 : 9 }}" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada kelas untuk filter ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($classroomRows)
                        <div class="flex flex-col gap-4 border-t border-slate-200 px-6 py-4 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                            <p>
                                Menampilkan {{ $classroomRows->firstItem() ?? 0 }}-{{ $classroomRows->lastItem() ?? 0 }}
                                dari {{ number_format($classroomRows->total(), 0, ',', '.') }} kelas tahun ajaran
                            </p>

                            {{ $classroomRows->links() }}
                        </div>
                    @endif
                </div>

                <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                    <x-admin.table-skeleton rows="5" :columns="$canManage ? 10 : 9" />
                </div>
            </div>
        </section>
    @endif

    @if ($showTemplateFormModal)
        <x-admin.modal-shell
            :show="true"
            :title="$this->formModalTitle()"
            :description="$this->formModalDescription()"
            maxWidth="3xl"
            target="saveTemplate"
            :message="$this->formSubmitLoadingLabel()"
            closeAction="closeTemplateFormModal"
        >
            <form wire:submit="saveTemplate" class="space-y-6">
                @if ($editingTemplateId && $modalTemplateLabel)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <p class="text-sm font-semibold text-slate-900">{{ $modalTemplateLabel }}</p>
                        @if ($modalTemplateMeta !== '')
                            <p class="mt-1 text-sm text-slate-500">{{ $modalTemplateMeta }}</p>
                        @endif
                    </div>
                @endif

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label for="template-institution" class="mb-2 block text-sm font-medium text-slate-700">Instansi *</label>
                        <select id="template-institution" wire:model.live="templateForm.institution_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Pilih instansi</option>
                            @foreach (($templateFieldOptions['institution_id'] ?? collect()) as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}{{ ! $option->is_active ? ' (nonaktif)' : '' }}</option>
                            @endforeach
                        </select>
                        @error('templateForm.institution_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="template-grade-level" class="mb-2 block text-sm font-medium text-slate-700">Tingkat *</label>
                        <select id="template-grade-level" wire:model.live="templateForm.grade_level_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Pilih tingkat</option>
                            @foreach (($templateFieldOptions['grade_level_id'] ?? collect()) as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}{{ ! $option->is_active ? ' (nonaktif)' : '' }}</option>
                            @endforeach
                        </select>
                        @error('templateForm.grade_level_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="template-major" class="mb-2 block text-sm font-medium text-slate-700">Jurusan</label>
                        <select id="template-major" wire:model.live="templateForm.major_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Umum / tanpa jurusan</option>
                            @foreach (($templateFieldOptions['major_id'] ?? collect()) as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}{{ ! $option->is_active ? ' (nonaktif)' : '' }}</option>
                            @endforeach
                        </select>
                        @error('templateForm.major_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="template-sort-order" class="mb-2 block text-sm font-medium text-slate-700">Urutan Tampil</label>
                        <input
                            id="template-sort-order"
                            type="number"
                            min="0"
                            wire:model="templateForm.sort_order"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('templateForm.sort_order')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="template-code" class="mb-2 block text-sm font-medium text-slate-700">Kode Master Kelas *</label>
                        <input
                            id="template-code"
                            type="text"
                            wire:model="templateForm.code"
                            placeholder="Contoh: 7-a atau 10-ipa-1"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('templateForm.code')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="template-name" class="mb-2 block text-sm font-medium text-slate-700">Nama Master Kelas *</label>
                        <input
                            id="template-name"
                            type="text"
                            wire:model="templateForm.name"
                            placeholder="Contoh: 7A atau 10 IPA 1"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('templateForm.name')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                            <input
                                type="checkbox"
                                wire:model="templateForm.is_active"
                                class="mt-1 rounded border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-500"
                            >
                            <span>
                                <span class="block text-sm font-medium text-slate-900">Status Aktif</span>
                                <span class="mt-1 block text-xs text-slate-500">Nonaktifkan jika master kelas tidak boleh dipakai lagi untuk pembentukan kelas tahun ajaran baru.</span>
                            </span>
                        </label>
                        @error('templateForm.is_active')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                    Delete permanen tetap dijalankan dari daftar, karena sistem harus memastikan master kelas ini belum dipakai membentuk kelas tahun ajaran.
                </div>

                <div class="flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-end">
                    <button
                        type="button"
                        wire:click="closeTemplateFormModal"
                        class="inline-flex items-center justify-center rounded-2xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Batal
                    </button>

                    <x-admin.loading-button target="saveTemplate" :loading="$this->formSubmitLoadingLabel()">
                        {{ $this->formSubmitLabel() }}
                    </x-admin.loading-button>
                </div>
            </form>
        </x-admin.modal-shell>
    @endif

    @if ($showInstanceFormModal)
        <x-admin.modal-shell
            :show="true"
            :title="$this->instanceFormModalTitle()"
            :description="$this->instanceFormModalDescription()"
            maxWidth="3xl"
            target="saveInstance"
            :message="$this->instanceFormSubmitLoadingLabel()"
            closeAction="closeInstanceFormModal"
        >
            <form wire:submit="saveInstance" class="space-y-6">
                @if ($editingInstanceId && $modalClassroomLabel)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <p class="text-sm font-semibold text-slate-900">{{ $modalClassroomLabel }}</p>
                        @if ($modalClassroomMeta !== '')
                            <p class="mt-1 text-sm text-slate-500">{{ $modalClassroomMeta }}</p>
                        @endif
                    </div>
                @endif

                <div class="grid gap-5 md:grid-cols-2">
                    @if (! $editingInstanceId)
                        <div>
                            <label for="instance-institution" class="mb-2 block text-sm font-medium text-slate-700">Instansi *</label>
                            <select id="instance-institution" wire:model.live="instanceForm.institution_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Pilih instansi</option>
                                @foreach (($instanceFieldOptions['institution_id'] ?? collect()) as $option)
                                    <option value="{{ $option->id }}">{{ $option->name }}{{ ! $option->is_active ? ' (nonaktif)' : '' }}</option>
                                @endforeach
                            </select>
                            @error('instanceForm.institution_id')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="instance-academic-year" class="mb-2 block text-sm font-medium text-slate-700">Tahun Ajaran *</label>
                            <select id="instance-academic-year" wire:model.live="instanceForm.academic_year_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Pilih tahun ajaran</option>
                                @foreach (($instanceFieldOptions['academic_year_id'] ?? collect()) as $option)
                                    <option value="{{ $option->id }}">{{ $option->name }}{{ ! $option->is_active ? ' (nonaktif)' : '' }}</option>
                                @endforeach
                            </select>
                            @error('instanceForm.academic_year_id')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label for="instance-template" class="mb-2 block text-sm font-medium text-slate-700">Master Kelas *</label>
                            <select id="instance-template" wire:model.live="instanceForm.classroom_template_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">{{ $instanceForm['institution_id'] === '' ? 'Pilih instansi dulu' : 'Pilih master kelas' }}</option>
                                @foreach ($instanceTemplateOptions as $template)
                                    <option value="{{ $template->id }}">
                                        {{ $template->name }} · {{ $template->code }}{{ ! $template->is_active ? ' (nonaktif)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('instanceForm.classroom_template_id')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div>
                        <label for="instance-code" class="mb-2 block text-sm font-medium text-slate-700">Kode Kelas *</label>
                        <input
                            id="instance-code"
                            type="text"
                            wire:model="instanceForm.code"
                            placeholder="Contoh: 7-a atau 10-ipa-1"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('instanceForm.code')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="instance-name" class="mb-2 block text-sm font-medium text-slate-700">Nama Kelas *</label>
                        <input
                            id="instance-name"
                            type="text"
                            wire:model="instanceForm.name"
                            placeholder="Contoh: 7A atau 10 IPA 1"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('instanceForm.name')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="instance-sort-order" class="mb-2 block text-sm font-medium text-slate-700">Urutan Tampil</label>
                        <input
                            id="instance-sort-order"
                            type="number"
                            min="0"
                            wire:model="instanceForm.sort_order"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('instanceForm.sort_order')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                            <input
                                type="checkbox"
                                wire:model="instanceForm.is_active"
                                class="mt-1 rounded border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-500"
                            >
                            <span>
                                <span class="block text-sm font-medium text-slate-900">Status Aktif</span>
                                <span class="mt-1 block text-xs text-slate-500">Nonaktifkan jika kelas tahun ajaran ini tidak lagi dipakai di operasional, tetapi histori datanya tetap harus dipertahankan.</span>
                            </span>
                        </label>
                        @error('instanceForm.is_active')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                @if (! $editingInstanceId && $selectedInstanceTemplate)
                    <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-4">
                        <p class="text-sm font-semibold text-blue-900">Master kelas terpilih</p>
                        <p class="mt-2 text-sm text-blue-800">
                            {{ $selectedInstanceTemplate->name }} · {{ $selectedInstanceTemplate->code }}
                            · {{ $selectedInstanceTemplate->gradeLevel?->name ?? 'Tanpa tingkat' }}
                            · {{ $selectedInstanceTemplate->major?->name ?? 'Umum' }}
                        </p>
                    </div>
                @endif

                @if ($editingInstanceId)
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        Relasi instansi, tahun ajaran, dan master kelas dikunci saat edit. Jika strukturnya salah, hapus kelas yang belum dipakai lalu bentuk ulang dari daftar.
                    </div>
                @else
                    <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                        Setelah kelas tahun ajaran dibentuk, jadwal pelajaran dan penempatan siswa akan mengacu ke kelas ini.
                    </div>
                @endif

                <div class="flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-end">
                    <button
                        type="button"
                        wire:click="closeInstanceFormModal"
                        class="inline-flex items-center justify-center rounded-2xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Batal
                    </button>

                    <x-admin.loading-button target="saveInstance" :loading="$this->instanceFormSubmitLoadingLabel()">
                        {{ $this->instanceFormSubmitLabel() }}
                    </x-admin.loading-button>
                </div>
            </form>
        </x-admin.modal-shell>
    @endif

    @if ($showDeleteModal)
        <x-admin.modal-shell
            :show="true"
            title="Konfirmasi Hapus Master Kelas"
            target="deleteTemplate"
            message="Memeriksa dan menghapus master kelas..."
            closeAction="cancelDeleteTemplate"
            maxWidth="xl"
        >
            <div class="space-y-5">
                <div>
                    <p class="text-sm font-medium text-slate-900">{{ $deleteTemplateLabel }}</p>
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

                @error('templateDelete')
                    <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        {{ $message }}
                    </div>
                @enderror

                <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-5">
                    <button
                        type="button"
                        wire:click="cancelDeleteTemplate"
                        class="inline-flex items-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Tutup
                    </button>

                    @if ($deleteResolution['can_delete'] ?? false)
                        <x-admin.loading-button
                            type="button"
                            variant="danger"
                            target="deleteTemplate"
                            loading="Menghapus master kelas..."
                            wire:click="deleteTemplate"
                        >
                            Hapus Permanen
                        </x-admin.loading-button>
                    @endif
                </div>
            </div>
        </x-admin.modal-shell>
    @endif

    @if ($showInstanceDeleteModal)
        <x-admin.modal-shell
            :show="true"
            title="Konfirmasi Hapus Kelas Tahun Ajaran"
            target="deleteInstance"
            message="Memeriksa dan menghapus kelas tahun ajaran..."
            closeAction="cancelDeleteInstance"
            maxWidth="xl"
        >
            <div class="space-y-5">
                <div>
                    <p class="text-sm font-medium text-slate-900">{{ $deleteClassroomLabel }}</p>
                    <p class="mt-2 text-sm text-slate-600">{{ $instanceDeleteResolution['message'] ?? '' }}</p>
                </div>

                @if (! empty($instanceDeleteResolution['usage']))
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-4">
                        <p class="text-sm font-semibold text-amber-900">Pemakaian terdeteksi</p>
                        <div class="mt-3 space-y-2 text-sm text-amber-800">
                            @foreach ($instanceDeleteResolution['usage'] as $usage)
                                <div class="flex items-center justify-between gap-4">
                                    <span>{{ $usage['label'] }}</span>
                                    <span class="font-semibold">{{ number_format($usage['count'], 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @error('instanceDelete')
                    <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        {{ $message }}
                    </div>
                @enderror

                <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-5">
                    <button
                        type="button"
                        wire:click="cancelDeleteInstance"
                        class="inline-flex items-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Tutup
                    </button>

                    @if ($instanceDeleteResolution['can_delete'] ?? false)
                        <x-admin.loading-button
                            type="button"
                            variant="danger"
                            target="deleteInstance"
                            loading="Menghapus kelas tahun ajaran..."
                            wire:click="deleteInstance"
                        >
                            Hapus Permanen
                        </x-admin.loading-button>
                    @endif
                </div>
            </div>
        </x-admin.modal-shell>
    @endif
</div>
