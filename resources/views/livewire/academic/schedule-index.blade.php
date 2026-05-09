<div class="space-y-6">
    @if ($bannerMessage !== '')
        <section class="rounded-2xl border px-5 py-4 text-sm shadow-sm {{ $bannerStyle === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' }}">
            {{ $bannerMessage }}
        </section>
    @endif

    <section class="grid grid-cols-2 gap-3 xl:grid-cols-5">
        <x-admin.stat-card label="Slot Jadwal" :value="number_format($stats['total'])" />
        <x-admin.stat-card label="Aktif" :value="number_format($stats['active'])" tone="emerald" />
        <x-admin.stat-card label="Kelas" :value="number_format($stats['classrooms'])" tone="blue" />
        <x-admin.stat-card label="Guru" :value="number_format($stats['teachers'])" />
        <x-admin.stat-card label="Beban Aktif" :value="number_format($stats['weekly_minutes']).' menit'" tone="amber" />
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <div class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">
                    Jadwal Pelajaran
                </div>
                <h3 class="mt-4 text-lg font-semibold text-slate-900">Manajemen jadwal per kelas tahun ajaran</h3>
                <p class="mt-1 max-w-3xl text-sm text-slate-500">Atur mapel, guru, hari, dan jam mengajar langsung pada kelas operasional per tahun ajaran. Jadwal yang sudah dipakai presensi tetap bisa dinonaktifkan, tetapi tidak bisa dihapus.</p>
            </div>

            @if ($canManage)
                <div class="flex flex-col gap-2 sm:flex-row">
                    <button
                        type="button"
                        wire:click="openScheduleConfigModal"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900"
                    >
                        Atur Jam Pelajaran
                    </button>

                    <button
                        type="button"
                        wire:click="openCreateScheduleModal"
                        class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800"
                    >
                        {{ $filteredClassroom ? 'Tambah Jadwal Kelas Ini' : 'Tambah Jadwal' }}
                    </button>
                </div>
            @endif
        </div>

        @if ($filteredClassroom)
            <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-4">
                <p class="text-sm font-semibold text-emerald-900">Konteks aktif: {{ $filteredClassroom->name }}</p>
                <p class="mt-2 text-sm text-emerald-800">
                    {{ $filteredClassroom->academicYear?->name ?? '-' }} ·
                    {{ $filteredClassroom->institution?->name ?? '-' }} ·
                    {{ $filteredClassroom->gradeLevel?->name ?? 'Tanpa tingkat' }} ·
                    {{ $filteredClassroom->major?->name ?? 'Umum' }}
                </p>
                @if ($filteredClassroom->institution)
                    <p class="mt-2 text-xs font-medium text-emerald-800">
                        Jam mulai {{ substr((string) ($filteredClassroom->institution->lesson_start_time ?? '07:00'), 0, 5) }} ·
                        1 JP {{ number_format((int) ($filteredClassroom->institution->jp_duration_minutes ?? 45), 0, ',', '.') }} menit ·
                        Maksimal {{ number_format((int) ($filteredClassroom->institution->jp_per_day_max ?? 10), 0, ',', '.') }} JP/hari ·
                        Istirahat: {{ $this->breakSummary($filteredClassroom->institution) }}
                    </p>
                @endif
            </div>
        @elseif ($scheduleContextInstitution)
            <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-4">
                <p class="text-sm font-semibold text-emerald-900">Konfigurasi jam pelajaran: {{ $scheduleContextInstitution->name }}</p>
                <p class="mt-2 text-sm text-emerald-800">
                    Mulai {{ substr((string) ($scheduleContextInstitution->lesson_start_time ?? '07:00'), 0, 5) }} ·
                    1 JP {{ number_format((int) ($scheduleContextInstitution->jp_duration_minutes ?? 45), 0, ',', '.') }} menit ·
                    Maksimal {{ number_format((int) ($scheduleContextInstitution->jp_per_day_max ?? 10), 0, ',', '.') }} JP/hari ·
                    Istirahat: {{ $this->breakSummary($scheduleContextInstitution) }}
                </p>
            </div>
        @else
            <div class="mt-5 rounded-2xl border border-blue-200 bg-blue-50 px-4 py-4 text-sm text-blue-900">
                Alur pakai: pilih kelas tahun ajaran, tambahkan slot mapel per hari, lalu gunakan jadwal aktif itu untuk presensi guru mapel dan pelacakan operasional akademik.
            </div>
        @endif
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Daftar Jadwal Mingguan</h3>
                <p class="mt-1 text-sm text-slate-500">Urutan ditampilkan dari hari, jam mulai, lalu prioritas jadwal. Gunakan filter untuk fokus ke instansi, kelas, guru, atau hari tertentu.</p>
            </div>

            <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                <div class="grid gap-3">
                    <x-admin.search-input
                        id="academic-schedule-search"
                        label="Cari jadwal"
                        placeholder="Cari mapel, guru, kelas, ruang, atau catatan..."
                        wire:model.live.debounce.350ms="search"
                    />
                </div>

                <div class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
                    <div>
                        <label for="academic-schedule-institution" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Instansi</label>
                        <select id="academic-schedule-institution" wire:model.live="institutionFilter" class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Semua instansi</option>
                            @foreach ($institutions as $institution)
                                <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="academic-schedule-year" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Tahun Ajaran</label>
                        <select id="academic-schedule-year" wire:model.live="academicYearFilter" class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Semua tahun ajaran</option>
                            @foreach ($academicYears as $academicYear)
                                <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="academic-schedule-classroom" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Kelas</label>
                        <select id="academic-schedule-classroom" wire:model.live="classroomFilter" class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Semua kelas</option>
                            @foreach ($classrooms as $classroom)
                                <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="academic-schedule-teacher" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Guru</label>
                        <select id="academic-schedule-teacher" wire:model.live="teacherFilter" class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Semua guru</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}">{{ $teacher->full_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="academic-schedule-day" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Hari</label>
                        <select id="academic-schedule-day" wire:model.live="dayFilter" class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Semua hari</option>
                            @foreach ($dayOptions as $dayValue => $dayLabel)
                                <option value="{{ $dayValue }}">{{ $dayLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="academic-schedule-per-page" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Per halaman</label>
                        <select id="academic-schedule-per-page" wire:model.live="perPage" class="block h-10 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @foreach ($this->perPageOptions() as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Aksi</span>
                        <x-admin.filter-reset-button action="resetFilters" />
                    </div>
                </div>
            </div>
        </div>

        <div class="relative">
            <div wire:loading.remove wire:target="{{ $tableLoadingTargets }}">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Hari</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Waktu</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Kelas</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Mata Pelajaran</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Guru</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Ruang</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Instansi</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                                @if ($canManage)
                                    <th class="px-6 py-3 text-right font-semibold text-slate-600">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($scheduleRows as $schedule)
                                <tr>
                                    <td class="px-6 py-4 font-semibold text-slate-900">{{ $schedule->day_of_week->label() }}</td>
                                    <td class="px-6 py-4 text-slate-600">
                                        <div class="font-medium text-slate-900">{{ $schedule->timeRange() }}</div>
                                        <div class="mt-1 text-xs text-slate-500">
                                            {{ number_format((int) ($schedule->jp_count ?? 1), 0, ',', '.') }} JP ·
                                            mulai JP {{ number_format((int) ($schedule->start_slot_number ?? 1), 0, ',', '.') }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-slate-900">{{ $schedule->classroom?->name ?? '-' }}</div>
                                        <div class="mt-1 text-xs text-slate-500">{{ $schedule->classroom?->gradeLevel?->name ?? '-' }} · {{ $schedule->academicYear?->name ?? '-' }}</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-slate-900">{{ $schedule->subject?->name ?? '-' }}</div>
                                        <div class="mt-1 text-xs text-slate-500">{{ $schedule->subject?->code ?? '-' }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-slate-600">{{ $schedule->teacher?->full_name ?? 'Belum ditentukan' }}</td>
                                    <td class="px-6 py-4 text-slate-600">
                                        <div>{{ $schedule->room ?? '-' }}</div>
                                        @if ($schedule->notes)
                                            <div class="mt-1 max-w-xs text-xs text-slate-500">{{ $schedule->notes }}</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-slate-600">{{ $schedule->institution?->name ?? '-' }}</td>
                                    <td class="px-6 py-4">
                                        <x-admin.status-badge :tone="$schedule->is_active ? 'success' : 'warning'">
                                            {{ $schedule->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </x-admin.status-badge>
                                    </td>
                                    @if ($canManage)
                                        <td class="px-6 py-4">
                                            <div class="flex items-center justify-end gap-3">
                                                <x-admin.toggle
                                                    :checked="$schedule->is_active"
                                                    onLabel="On"
                                                    offLabel="Off"
                                                    :showLabel="false"
                                                    wire:change="toggleScheduleStatus('{{ $schedule->id }}')"
                                                    wire:loading.attr="disabled"
                                                    wire:target="toggleScheduleStatus"
                                                />

                                                <x-admin.record-actions>
                                                    <x-admin.record-action
                                                        icon="edit"
                                                        label="Edit"
                                                        wire:click="openEditScheduleModal('{{ $schedule->id }}')"
                                                        title="Edit jadwal"
                                                        aria-label="Edit jadwal {{ $schedule->subject?->name ?? 'pelajaran' }}"
                                                    />
                                                    <x-admin.record-action
                                                        variant="danger"
                                                        icon="trash"
                                                        label="Hapus"
                                                        wire:click="confirmDeleteSchedule('{{ $schedule->id }}')"
                                                        title="Hapus jadwal"
                                                        aria-label="Hapus jadwal {{ $schedule->subject?->name ?? 'pelajaran' }}"
                                                    />
                                                </x-admin.record-actions>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canManage ? 9 : 8 }}" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada jadwal untuk filter ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($scheduleRows->hasPages())
                    <div class="border-t border-slate-200 px-6 py-4">
                        {{ $scheduleRows->links() }}
                    </div>
                @endif
            </div>

            <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                <x-admin.table-skeleton rows="6" :columns="$canManage ? 9 : 8" />
            </div>
        </div>
    </section>

    @if ($showFormModal)
        <x-admin.modal-shell
            :show="true"
            :title="$editingScheduleId ? 'Ubah Jadwal Pelajaran' : 'Tambah Jadwal Pelajaran'"
            :description="$editingScheduleId ? 'Perbarui slot mapel aktif pada kelas tahun ajaran yang sudah dibentuk.' : 'Lengkapi konteks kelas, mapel, guru, dan jam mengajar untuk membentuk slot jadwal mingguan.'"
            target="saveSchedule"
            message="Menyimpan jadwal pelajaran..."
            closeAction="closeFormModal"
            maxWidth="4xl"
        >
            <form wire:submit="saveSchedule" class="space-y-6">
                @if ($editingScheduleId && $modalScheduleLabel)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <p class="text-sm font-semibold text-slate-900">{{ $modalScheduleLabel }}</p>
                        @if ($modalScheduleMeta !== '')
                            <p class="mt-1 text-sm text-slate-500">{{ $modalScheduleMeta }}</p>
                        @endif
                    </div>
                @endif

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label for="schedule-institution-id" class="mb-2 block text-sm font-medium text-slate-700">Instansi</label>
                        <select
                            id="schedule-institution-id"
                            wire:model.live="scheduleForm.institution_id"
                            @disabled($editingScheduleId)
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500 disabled:bg-slate-100 disabled:text-slate-500"
                        >
                            <option value="">Pilih instansi</option>
                            @foreach ($fieldOptions['institution_id'] as $institution)
                                <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                            @endforeach
                        </select>
                        @error('scheduleForm.institution_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="schedule-academic-year-id" class="mb-2 block text-sm font-medium text-slate-700">Tahun Ajaran</label>
                        <select
                            id="schedule-academic-year-id"
                            wire:model.live="scheduleForm.academic_year_id"
                            @disabled($editingScheduleId)
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500 disabled:bg-slate-100 disabled:text-slate-500"
                        >
                            <option value="">Pilih tahun ajaran</option>
                            @foreach ($fieldOptions['academic_year_id'] as $academicYear)
                                <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                            @endforeach
                        </select>
                        @error('scheduleForm.academic_year_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="schedule-classroom-id" class="mb-2 block text-sm font-medium text-slate-700">Kelas Tahun Ajaran</label>
                        <select
                            id="schedule-classroom-id"
                            wire:key="schedule-classroom-{{ $scheduleForm['institution_id'] ?? 'none' }}-{{ $scheduleForm['academic_year_id'] ?? 'none' }}"
                            wire:model.live="scheduleForm.classroom_id"
                            @disabled($editingScheduleId)
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500 disabled:bg-slate-100 disabled:text-slate-500"
                        >
                            <option value="">Pilih kelas tahun ajaran</option>
                            @foreach ($classroomOptions as $classroom)
                                <option value="{{ $classroom->id }}">{{ $classroom->name }} · {{ $classroom->academicYear?->name ?? '-' }} · {{ $classroom->institution?->name ?? '-' }}</option>
                            @endforeach
                        </select>
                        <p class="mt-2 text-xs text-slate-500">Pilih kelas dulu. Instansi dan tahun ajaran akan mengikuti kelas yang dipilih.</p>
                        @error('scheduleForm.classroom_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="schedule-academic-subject-id" class="mb-2 block text-sm font-medium text-slate-700">Mata Pelajaran</label>
                        <select
                            id="schedule-academic-subject-id"
                            wire:key="schedule-subject-{{ $scheduleForm['classroom_id'] ?? 'none' }}"
                            wire:model.live="scheduleForm.academic_subject_id"
                            @disabled(! $selectedScheduleClassroom)
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500 disabled:bg-slate-100 disabled:text-slate-500"
                        >
                            <option value="">{{ $selectedScheduleClassroom ? 'Pilih mata pelajaran' : 'Pilih kelas dulu' }}</option>
                            @foreach ($subjectOptions as $subject)
                                <option value="{{ $subject->id }}">{{ $subject->name }} · {{ $subject->code }}</option>
                            @endforeach
                        </select>
                        @if ($selectedScheduleClassroom && $subjectOptions->isEmpty())
                            <p class="mt-2 text-sm text-amber-700">Belum ada mata pelajaran aktif untuk instansi, tingkat, atau jurusan kelas ini.</p>
                        @endif
                        @error('scheduleForm.academic_subject_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="schedule-teacher-id" class="mb-2 block text-sm font-medium text-slate-700">Guru Pengajar</label>
                        <select
                            id="schedule-teacher-id"
                            wire:key="schedule-teacher-{{ $scheduleForm['classroom_id'] ?? 'none' }}-{{ $scheduleForm['institution_id'] ?? 'none' }}"
                            wire:model.live="scheduleForm.teacher_id"
                            @disabled(! $selectedScheduleClassroom)
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500 disabled:bg-slate-100 disabled:text-slate-500"
                        >
                            <option value="">{{ $selectedScheduleClassroom ? 'Belum ditentukan' : 'Pilih kelas dulu' }}</option>
                            @foreach ($teacherOptions as $teacher)
                                <option value="{{ $teacher->id }}">{{ $teacher->full_name }}</option>
                            @endforeach
                        </select>
                        @if ($selectedScheduleClassroom && $teacherOptions->isEmpty())
                            <p class="mt-2 text-sm text-amber-700">Belum ada guru pada instansi kelas ini.</p>
                        @endif
                        @error('scheduleForm.teacher_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="schedule-day-of-week" class="mb-2 block text-sm font-medium text-slate-700">Hari</label>
                        <select
                            id="schedule-day-of-week"
                            wire:model="scheduleForm.day_of_week"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                            @foreach ($dayOptions as $dayValue => $dayLabel)
                                <option value="{{ $dayValue }}">{{ $dayLabel }}</option>
                            @endforeach
                        </select>
                        @error('scheduleForm.day_of_week')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="schedule-room" class="mb-2 block text-sm font-medium text-slate-700">Ruang</label>
                        <input
                            id="schedule-room"
                            type="text"
                            wire:model="scheduleForm.room"
                            placeholder="Contoh: Ruang 10 IPA 1"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('scheduleForm.room')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="schedule-start-slot-number" class="mb-2 block text-sm font-medium text-slate-700">Mulai JP Ke</label>
                        <select
                            id="schedule-start-slot-number"
                            wire:model.live="scheduleForm.start_slot_number"
                            @disabled(! $selectedScheduleInstitution)
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500 disabled:bg-slate-100 disabled:text-slate-500"
                        >
                            @forelse ($slotOptions as $slot)
                                <option value="{{ $slot['value'] }}">{{ $slot['label'] }}</option>
                            @empty
                                <option value="1">Pilih kelas dulu</option>
                            @endforelse
                        </select>
                        @error('scheduleForm.start_slot_number')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="schedule-jp-count" class="mb-2 block text-sm font-medium text-slate-700">Jumlah JP Pertemuan</label>
                        <select
                            id="schedule-jp-count"
                            wire:model.live="scheduleForm.jp_count"
                            @disabled(! $selectedScheduleInstitution)
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500 disabled:bg-slate-100 disabled:text-slate-500"
                        >
                            @forelse ($jpCountOptions as $option)
                                <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                            @empty
                                <option value="1">Pilih kelas dulu</option>
                            @endforelse
                        </select>
                        @error('scheduleForm.jp_count')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-sm font-semibold text-slate-900">Waktu hasil konfigurasi</p>
                            @if ($selectedScheduleInstitution && $schedulePreviewTimeRange !== '')
                                <p class="mt-2 text-sm text-slate-700">
                                    {{ $schedulePreviewTimeRange }} ·
                                    1 JP {{ number_format((int) ($selectedScheduleInstitution->jp_duration_minutes ?? 45), 0, ',', '.') }} menit ·
                                    {{ number_format((int) ($scheduleForm['jp_count'] ?? 1), 0, ',', '.') }} JP
                                </p>
                                <p class="mt-1 text-xs text-slate-500">Istirahat: {{ $this->breakSummary($selectedScheduleInstitution) }}. Jika slot melewati istirahat, jam selesai otomatis bergeser.</p>
                            @else
                                <p class="mt-2 text-sm text-slate-500">Pilih kelas atau instansi terlebih dahulu untuk melihat hasil jam mulai dan selesai.</p>
                            @endif
                            @error('scheduleForm.start_time')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                            @error('scheduleForm.end_time')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="md:col-span-2">
                        <label for="schedule-notes" class="mb-2 block text-sm font-medium text-slate-700">Catatan</label>
                        <textarea
                            id="schedule-notes"
                            wire:model="scheduleForm.notes"
                            rows="3"
                            placeholder="Opsional. Misal: sesi laboratorium, kelas gabungan, atau catatan operasional."
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        ></textarea>
                        @error('scheduleForm.notes')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="schedule-sort-order" class="mb-2 block text-sm font-medium text-slate-700">Urutan Tampil</label>
                        <input
                            id="schedule-sort-order"
                            type="number"
                            min="0"
                            wire:model="scheduleForm.sort_order"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('scheduleForm.sort_order')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-1">
                        <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                            <input
                                type="checkbox"
                                wire:model="scheduleForm.is_active"
                                class="mt-1 rounded border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-500"
                            >
                            <span>
                                <span class="block text-sm font-medium text-slate-900">Status Aktif</span>
                                <span class="mt-1 block text-xs text-slate-500">Nonaktifkan jika slot ini tidak dipakai lagi, tetapi histori presensinya tetap harus dipertahankan.</span>
                            </span>
                        </label>
                        @error('scheduleForm.is_active')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                @if ($selectedScheduleClassroom)
                    <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-4">
                        <p class="text-sm font-semibold text-blue-900">Kelas terpilih</p>
                        <p class="mt-2 text-sm text-blue-800">
                            {{ $selectedScheduleClassroom->name }} ·
                            {{ $selectedScheduleClassroom->academicYear?->name ?? '-' }} ·
                            {{ $selectedScheduleClassroom->gradeLevel?->name ?? 'Tanpa tingkat' }} ·
                            {{ $selectedScheduleClassroom->major?->name ?? 'Umum' }}
                        </p>
                    </div>
                @endif

                @if ($editingScheduleId)
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        Relasi instansi, tahun ajaran, dan kelas dikunci saat edit. Jika konteks kelas salah, hapus slot yang belum dipakai lalu buat ulang pada kelas yang benar.
                    </div>
                @else
                    <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                        Sistem akan menolak jadwal yang bentrok pada kelas yang sama atau guru yang sama di hari dan jam yang beririsan.
                    </div>
                @endif

                <div class="flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-end">
                    <button
                        type="button"
                        wire:click="closeFormModal"
                        class="inline-flex items-center justify-center rounded-2xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Batal
                    </button>

                    <x-admin.loading-button target="saveSchedule" :loading="$this->formSubmitLoadingLabel()">
                        {{ $this->formSubmitLabel() }}
                    </x-admin.loading-button>
                </div>
            </form>
        </x-admin.modal-shell>
    @endif

    @if ($showScheduleConfigModal)
        <x-admin.modal-shell
            :show="true"
            title="Atur Jam Pelajaran"
            description="Konfigurasi ini berlaku per instansi dan dipakai untuk menghitung waktu jadwal dari JP mulai dan jumlah JP."
            target="saveScheduleConfig"
            message="Menyimpan konfigurasi jam pelajaran..."
            closeAction="closeScheduleConfigModal"
            maxWidth="2xl"
        >
            <form wire:submit="saveScheduleConfig" class="space-y-6">
                <div class="grid gap-5 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label for="schedule-config-institution" class="mb-2 block text-sm font-medium text-slate-700">Instansi</label>
                        <select
                            id="schedule-config-institution"
                            wire:model.live="scheduleConfigForm.institution_id"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                            <option value="">Pilih instansi</option>
                            @foreach ($institutions as $institution)
                                <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                            @endforeach
                        </select>
                        @error('scheduleConfigForm.institution_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="schedule-config-lesson-start-time" class="mb-2 block text-sm font-medium text-slate-700">Jam Mulai Pelajaran</label>
                        <input
                            id="schedule-config-lesson-start-time"
                            type="time"
                            wire:model="scheduleConfigForm.lesson_start_time"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('scheduleConfigForm.lesson_start_time')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="schedule-config-jp-duration" class="mb-2 block text-sm font-medium text-slate-700">Durasi 1 JP (menit)</label>
                        <input
                            id="schedule-config-jp-duration"
                            type="number"
                            min="1"
                            max="180"
                            wire:model="scheduleConfigForm.jp_duration_minutes"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('scheduleConfigForm.jp_duration_minutes')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="schedule-config-jp-max" class="mb-2 block text-sm font-medium text-slate-700">Maksimal JP Per Hari</label>
                        <input
                            id="schedule-config-jp-max"
                            type="number"
                            min="1"
                            max="24"
                            wire:model="scheduleConfigForm.jp_per_day_max"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('scheduleConfigForm.jp_per_day_max')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-sm font-semibold text-slate-900">Jam Istirahat</p>
                            <p class="mt-1 text-xs text-slate-500">Kosongkan jika tidak ada. Sistem akan melewati interval istirahat saat menghitung jam selesai jadwal.</p>

                            <div class="mt-4 space-y-4">
                                @foreach ([0, 1] as $breakIndex)
                                    <div class="grid gap-3 rounded-xl border border-white bg-white px-3 py-3 md:grid-cols-2">
                                        <div>
                                            <label for="schedule-config-break-{{ $breakIndex }}-start" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-500">Istirahat {{ $breakIndex + 1 }} Mulai</label>
                                            <input
                                                id="schedule-config-break-{{ $breakIndex }}-start"
                                                type="time"
                                                wire:model="scheduleConfigForm.breaks.{{ $breakIndex }}.start_time"
                                                class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                            >
                                            @error("scheduleConfigForm.breaks.{$breakIndex}.start_time")
                                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="schedule-config-break-{{ $breakIndex }}-end" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-500">Istirahat {{ $breakIndex + 1 }} Selesai</label>
                                            <input
                                                id="schedule-config-break-{{ $breakIndex }}-end"
                                                type="time"
                                                wire:model="scheduleConfigForm.breaks.{{ $breakIndex }}.end_time"
                                                class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                            >
                                            @error("scheduleConfigForm.breaks.{$breakIndex}.end_time")
                                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                        Contoh: mulai 08:00, durasi 30 menit, istirahat 09:00-09:15, mulai JP 1 dan jumlah 3 JP akan menghasilkan 08:00 - 09:45.
                    </div>
                </div>

                <div class="flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-end">
                    <button
                        type="button"
                        wire:click="closeScheduleConfigModal"
                        class="inline-flex items-center justify-center rounded-2xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Batal
                    </button>

                    <x-admin.loading-button target="saveScheduleConfig" loading="Menyimpan konfigurasi...">
                        Simpan Konfigurasi
                    </x-admin.loading-button>
                </div>
            </form>
        </x-admin.modal-shell>
    @endif

    @if ($showDeleteModal)
        <x-admin.modal-shell
            :show="true"
            title="Konfirmasi Hapus Jadwal Pelajaran"
            target="deleteSchedule"
            message="Memeriksa dan menghapus jadwal..."
            closeAction="cancelDeleteSchedule"
            maxWidth="xl"
        >
            <div class="space-y-5">
                <div>
                    <p class="text-sm font-medium text-slate-900">{{ $deleteScheduleLabel }}</p>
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

                @error('scheduleDelete')
                    <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        {{ $message }}
                    </div>
                @enderror

                <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-5">
                    <button
                        type="button"
                        wire:click="cancelDeleteSchedule"
                        class="inline-flex items-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Tutup
                    </button>

                    @if ($deleteResolution['can_delete'] ?? false)
                        <x-admin.loading-button
                            type="button"
                            variant="danger"
                            target="deleteSchedule"
                            loading="Menghapus jadwal pelajaran..."
                            wire:click="deleteSchedule"
                        >
                            Hapus Permanen
                        </x-admin.loading-button>
                    @endif
                </div>
            </div>
        </x-admin.modal-shell>
    @endif
</div>
