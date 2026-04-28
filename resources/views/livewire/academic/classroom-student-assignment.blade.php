<div class="space-y-6">
    @if ($bannerMessage !== '')
        <section class="rounded-2xl border px-5 py-4 text-sm shadow-sm {{ $bannerStyle === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' }}">
            {{ $bannerMessage }}
        </section>
    @endif

    <section class="grid grid-cols-1 gap-3 md:grid-cols-3">
        <x-admin.stat-card label="Siswa di Kelas" :value="number_format($stats['assigned'])" tone="emerald" />
        <x-admin.stat-card label="Kandidat" :value="number_format($stats['candidates'])" tone="blue" />
        <x-admin.stat-card label="Dipilih" :value="number_format($stats['selected'])" tone="amber" />
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <div class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">
                    Penempatan Siswa
                </div>
                <h3 class="mt-4 text-lg font-semibold text-slate-900">{{ $classroom->name }}</h3>
                <p class="mt-1 max-w-3xl text-sm text-slate-500">
                    {{ $classroom->academicYear?->name ?? '-' }} ·
                    {{ $classroom->institution?->name ?? '-' }} ·
                    {{ $classroom->gradeLevel?->name ?? 'Tanpa tingkat' }} ·
                    {{ $classroom->major?->name ?? 'Umum' }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('academic.classes.index', ['tab' => 'instances']) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                    Kembali ke Kelas
                </a>
                <a href="{{ route('academic.schedules.index', ['institution' => $classroom->institution_id, 'year' => $classroom->academic_year_id, 'classroom' => $classroom->id]) }}" class="inline-flex items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-100">
                    Lihat Jadwal
                </a>
            </div>
        </div>
    </section>

    @if ($canManage)
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Tambah siswa ke kelas ini</h3>
                    <p class="mt-1 text-sm text-slate-500">Pilih siswa dari instansi yang sama, lalu simpan penempatan untuk tahun ajaran kelas ini.</p>
                </div>

                <div class="mt-5 grid gap-4 lg:grid-cols-[minmax(0,1fr)_220px_140px]">
                    <x-admin.search-input
                        id="assignment-search"
                        label="Cari siswa"
                        placeholder="Cari nama, NIS, atau NISN"
                        wire:model.live.debounce.300ms="search"
                    />

                    <div>
                        <label for="assignment-status" class="mb-2 block text-sm font-medium text-slate-700">Status</label>
                        <select id="assignment-status" wire:model.live="statusFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @foreach ($statusOptions as $statusValue => $statusLabel)
                                <option value="{{ $statusValue }}">{{ $statusLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="assignment-per-page" class="mb-2 block text-sm font-medium text-slate-700">Per halaman</label>
                        <select id="assignment-per-page" wire:model.live="perPage" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @foreach ($this->perPageOptions() as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <form wire:submit="assignSelected" class="space-y-0">
                <div class="relative">
                    <div wire:loading.remove wire:target="{{ $tableLoadingTargets }}">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="w-12 px-6 py-3 text-left font-semibold text-slate-600">Pilih</th>
                                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Siswa</th>
                                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Kelas Saat Ini</th>
                                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Tingkat</th>
                                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @forelse ($candidateStudents as $student)
                                        @php($statusTone = $student->status === 'active' ? 'success' : ($student->status === 'suspended' ? 'danger' : 'warning'))
                                        <tr>
                                            <td class="px-6 py-4">
                                                <input
                                                    type="checkbox"
                                                    value="{{ $student->id }}"
                                                    wire:model="selectedStudentIds"
                                                    class="rounded border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-500"
                                                >
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="font-semibold text-slate-900">{{ $student->full_name }}</div>
                                                <div class="mt-1 text-xs text-slate-500">{{ $student->nis ?? '-' }} · {{ $student->nisn ?? 'NISN kosong' }}</div>
                                            </td>
                                            <td class="px-6 py-4 text-slate-600">
                                                <div>{{ $student->classroom?->name ?? 'Belum ada kelas' }}</div>
                                                <div class="mt-1 text-xs text-slate-500">{{ $student->academicYear?->name ?? 'Tanpa tahun ajaran' }}</div>
                                            </td>
                                            <td class="px-6 py-4 text-slate-600">
                                                {{ $student->gradeLevel?->name ?? '-' }} · {{ $student->major?->name ?? 'Umum' }}
                                            </td>
                                            <td class="px-6 py-4">
                                                <x-admin.status-badge :tone="$statusTone">
                                                    {{ $statusOptions[$student->status] ?? $student->status }}
                                                </x-admin.status-badge>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">Tidak ada kandidat siswa untuk filter ini.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @if ($candidateStudents->hasPages())
                            <div class="border-t border-slate-200 px-6 py-4">
                                {{ $candidateStudents->links() }}
                            </div>
                        @endif
                    </div>

                    <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                        <x-admin.table-skeleton rows="6" columns="5" />
                    </div>
                </div>

                <div class="grid gap-4 border-t border-slate-200 px-6 py-5 lg:grid-cols-[180px_180px_minmax(0,1fr)_auto] lg:items-end">
                    <div>
                        <label for="assignment-started-at" class="mb-2 block text-sm font-medium text-slate-700">Tanggal Mulai</label>
                        <input
                            id="assignment-started-at"
                            type="date"
                            wire:model="assignmentStartedAt"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('assignmentStartedAt')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="assignment-ended-at" class="mb-2 block text-sm font-medium text-slate-700">Tanggal Selesai</label>
                        <input
                            id="assignment-ended-at"
                            type="date"
                            wire:model="assignmentEndedAt"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('assignmentEndedAt')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="assignment-notes" class="mb-2 block text-sm font-medium text-slate-700">Catatan</label>
                        <input
                            id="assignment-notes"
                            type="text"
                            wire:model="assignmentNotes"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                        @error('assignmentNotes')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-admin.loading-button target="assignSelected" loading="Menyimpan penempatan..." :disabled="count($selectedStudentIds) === 0">
                        Tempatkan Siswa
                    </x-admin.loading-button>
                </div>

                @error('selectedStudentIds')
                    <div class="border-t border-rose-100 bg-rose-50 px-6 py-3 text-sm text-rose-700">
                        {{ $message }}
                    </div>
                @enderror
            </form>
        </section>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <h3 class="text-lg font-semibold text-slate-900">Siswa aktif di kelas ini</h3>
            <p class="mt-1 text-sm text-slate-500">Daftar ini mengikuti relasi aktif pada data siswa dan histori penempatan kelas.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Siswa</th>
                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Mulai</th>
                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Selesai</th>
                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                        @if ($canManage)
                            <th class="px-6 py-3 text-right font-semibold text-slate-600">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($assignedStudents as $student)
                        @php($assignment = $student->classroomAssignments->first())
                        @php($statusTone = $student->status === 'active' ? 'success' : ($student->status === 'suspended' ? 'danger' : 'warning'))
                        <tr>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-900">{{ $student->full_name }}</div>
                                <div class="mt-1 text-xs text-slate-500">{{ $student->nis ?? '-' }} · {{ $student->phone ?? '-' }}</div>
                            </td>
                            <td class="px-6 py-4 text-slate-600">{{ $assignment?->started_at?->format('d M Y') ?? '-' }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $assignment?->ended_at?->format('d M Y') ?? '-' }}</td>
                            <td class="px-6 py-4">
                                <x-admin.status-badge :tone="$statusTone">
                                    {{ $statusOptions[$student->status] ?? $student->status }}
                                </x-admin.status-badge>
                            </td>
                            @if ($canManage)
                                <td class="px-6 py-4">
                                    <x-admin.record-actions class="justify-end">
                                        <x-admin.record-action
                                            icon="edit"
                                            label="Edit"
                                            :href="route('students.edit', $student)"
                                        />
                                        <x-admin.record-action
                                            variant="danger"
                                            icon="trash"
                                            label="Keluarkan"
                                            wire:click="confirmRemoveStudent('{{ $student->id }}')"
                                        />
                                    </x-admin.record-actions>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 5 : 4 }}" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada siswa aktif pada kelas ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($showRemoveModal)
        <x-admin.modal-shell
            :show="true"
            title="Keluarkan Siswa dari Kelas"
            target="removeStudent"
            message="Menyimpan perubahan penempatan..."
            closeAction="cancelRemoveStudent"
            maxWidth="xl"
        >
            <div class="space-y-5">
                <div>
                    <p class="text-sm font-semibold text-slate-900">{{ $removeStudentLabel }}</p>
                    <p class="mt-2 text-sm text-slate-600">Siswa akan dilepas dari kelas ini, tetapi histori penempatannya tetap disimpan.</p>
                </div>

                <div>
                    <label for="remove-ended-at" class="mb-2 block text-sm font-medium text-slate-700">Tanggal Keluar</label>
                    <input
                        id="remove-ended-at"
                        type="date"
                        wire:model="removeEndedAt"
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                    >
                    @error('removeEndedAt')
                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="remove-notes" class="mb-2 block text-sm font-medium text-slate-700">Catatan</label>
                    <textarea
                        id="remove-notes"
                        wire:model="removeNotes"
                        rows="3"
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                    ></textarea>
                    @error('removeNotes')
                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                @error('removeStudent')
                    <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        {{ $message }}
                    </div>
                @enderror

                <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-5">
                    <button
                        type="button"
                        wire:click="cancelRemoveStudent"
                        class="inline-flex items-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Batal
                    </button>

                    <x-admin.loading-button
                        type="button"
                        variant="danger"
                        target="removeStudent"
                        loading="Mengeluarkan siswa..."
                        wire:click="removeStudent"
                    >
                        Keluarkan
                    </x-admin.loading-button>
                </div>
            </div>
        </x-admin.modal-shell>
    @endif
</div>
