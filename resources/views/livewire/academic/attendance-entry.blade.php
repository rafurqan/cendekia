<form wire:submit="save" class="relative space-y-6">
    <x-admin.loading-overlay target="save" message="Menyimpan presensi..." />

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-4 border-b border-slate-200 px-6 py-5 xl:flex-row xl:items-end xl:justify-between">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Jenis Presensi</h3>
                <p class="mt-1 text-sm text-slate-500">Pilih jenis input sesuai data yang sedang dicatat.</p>
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach ($tabs as $tabKey => $tabLabel)
                    <button
                        type="button"
                        wire:click="setMode('{{ $tabKey }}')"
                        class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition {{ $entryMode === $tabKey ? 'bg-emerald-700 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:border-slate-400 hover:text-slate-900' }}"
                    >
                        {{ $tabLabel }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="grid gap-4 p-6 lg:grid-cols-5">
            <div>
                <label for="academic-attendance-entry-date" class="mb-2 block text-sm font-medium text-slate-700">Tanggal</label>
                <input id="academic-attendance-entry-date" type="date" wire:model.live="attendanceDate" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                <x-input-error :messages="$errors->get('attendanceDate')" class="mt-2" />
            </div>

            <div>
                <label for="academic-attendance-entry-institution" class="mb-2 block text-sm font-medium text-slate-700">Instansi</label>
                <select id="academic-attendance-entry-institution" wire:model.live="institutionFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua instansi</option>
                    @foreach ($institutions as $institution)
                        <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="academic-attendance-entry-year" class="mb-2 block text-sm font-medium text-slate-700">Tahun Ajaran</label>
                <select id="academic-attendance-entry-year" wire:model.live="academicYearFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua tahun ajaran</option>
                    @foreach ($academicYears as $academicYear)
                        <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="academic-attendance-entry-classroom" class="mb-2 block text-sm font-medium text-slate-700">Kelas</label>
                <select id="academic-attendance-entry-classroom" wire:model.live="classroomFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua kelas</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="academic-attendance-entry-schedule" class="mb-2 block text-sm font-medium text-slate-700">Jadwal Mapel</label>
                <select id="academic-attendance-entry-schedule" wire:model.live="scheduleFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500" @disabled($entryMode !== 'subjects')>
                    <option value="">Pilih jadwal</option>
                    @foreach ($schedules as $schedule)
                        <option value="{{ $schedule->id }}">
                            {{ $schedule->day_of_week->label() }} · {{ $schedule->timeRange() }} · {{ $schedule->subject?->name }} · {{ $schedule->classroom?->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-200 px-6 py-5 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Daftar Presensi</h3>
                <p class="mt-1 text-sm text-slate-500">
                    @if ($entryMode === 'subjects')
                        Pilih jadwal mapel untuk mencatat sesi mengajar guru.
                    @elseif ($entryMode === 'staff')
                        Guru dan staf aktif ditampilkan sesuai filter instansi.
                    @else
                        Pilih kelas agar daftar siswa yang dipresensi sesuai rombel.
                    @endif
                </p>
            </div>

            <x-admin.loading-button target="save" loading="Menyimpan...">
                Simpan Presensi
            </x-admin.loading-button>
        </div>

        <div wire:loading.remove wire:target="entryMode,attendanceDate,institutionFilter,academicYearFilter,classroomFilter,scheduleFilter,setMode">
            @if ($requiresClassroom)
                <div class="px-6 py-12 text-center text-sm text-slate-500">Pilih kelas terlebih dahulu untuk input presensi harian siswa.</div>
            @elseif ($requiresSchedule)
                <div class="px-6 py-12 text-center text-sm text-slate-500">Pilih jadwal mapel terlebih dahulu untuk input presensi guru mapel.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Nama</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Tipe</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Konteks</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                                @if ($entryMode === 'subjects')
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Menit</th>
                                @endif
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($rows as $row)
                                <tr>
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-slate-900">{{ $row['name'] }}</div>
                                        @if ($row['existing'])
                                            <div class="mt-1 text-xs font-medium text-emerald-700">Sudah tercatat</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-slate-600">{{ $row['type'] }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ $row['context'] }}</td>
                                    <td class="px-6 py-4">
                                        <select wire:model.defer="statuses.{{ $row['key'] }}" class="block w-36 rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                            @foreach ($statusOptions as $status)
                                                <option value="{{ $status->value }}">{{ $status->label() }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    @if ($entryMode === 'subjects')
                                        <td class="px-6 py-4">
                                            <input type="number" min="0" max="600" step="5" wire:model.defer="minutes.{{ $row['key'] }}" class="block w-28 rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        </td>
                                    @endif
                                    <td class="px-6 py-4">
                                        <input type="text" maxlength="500" wire:model.defer="notes.{{ $row['key'] }}" class="block min-w-48 rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500" placeholder="Opsional">
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $entryMode === 'subjects' ? 6 : 5 }}" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada data untuk filter ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="p-6" wire:loading.block wire:target="entryMode,attendanceDate,institutionFilter,academicYearFilter,classroomFilter,scheduleFilter,setMode">
            <x-admin.table-skeleton rows="5" columns="6" />
        </div>
    </section>
</form>
