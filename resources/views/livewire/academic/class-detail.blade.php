<div class="space-y-6">
    @if ($bannerMessage !== '')
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ $bannerMessage }}
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">{{ $classroom->name }}</h3>
                    <p class="mt-1 text-sm text-slate-500">{{ $classroom->institution?->name }} · {{ $classroom->academicPeriod?->code }} · {{ $classroom->academicPeriod?->curriculum?->name }}</p>
                </div>
                <a href="{{ route('academic.classes.students', $classroom) }}" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800">Atur Siswa</a>
            </div>

            <div class="mt-5 grid gap-3 sm:grid-cols-4">
                <x-admin.stat-card label="Siswa" :value="number_format($classroom->students->count())" />
                <x-admin.stat-card label="Kapasitas" :value="number_format($classroom->capacity)" />
                <x-admin.stat-card label="Mapel" :value="number_format($classroom->teachingAssignments->count())" />
                <x-admin.stat-card label="Slot" :value="number_format($classroom->scheduleEntries->count())" />
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h4 class="font-semibold text-slate-900">Wali Kelas</h4>
            @php($primaryHomeroom = $classroom->homeroomAssignments->where('role', 'PRIMARY')->where('status', 'ACTIVE')->first())
            <p class="mt-2 text-sm text-slate-600">{{ $primaryHomeroom?->teacher?->full_name ?? 'Belum ada wali utama' }}</p>
            <p class="mt-1 text-xs text-slate-500">Riwayat: {{ number_format($classroom->homeroomAssignments->count()) }} penugasan</p>

            @if ($canManage)
                <form wire:submit="saveHomeroom" class="mt-4 space-y-3">
                    <select wire:model="homeroomForm.teacher_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Pilih guru</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}">{{ $teacher->full_name }}</option>
                        @endforeach
                    </select>
                    <div class="grid grid-cols-2 gap-2">
                        <select wire:model="homeroomForm.role" class="rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="PRIMARY">PRIMARY</option>
                            <option value="CO_HOMEROOM">CO_HOMEROOM</option>
                        </select>
                        <input wire:model="homeroomForm.start_date" type="date" class="rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    </div>
                    <textarea wire:model="homeroomForm.notes" rows="2" placeholder="Catatan pergantian wali" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                    <x-admin.loading-button target="saveHomeroom" type="submit">Simpan Wali</x-admin.loading-button>
                </form>
            @endif
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 pt-4">
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="setTab('students')" class="{{ $tab === 'students' ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-700' }} rounded-lg px-3 py-2 text-sm font-semibold">Siswa</button>
                <button type="button" wire:click="setTab('teachers')" class="{{ $tab === 'teachers' ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-700' }} rounded-lg px-3 py-2 text-sm font-semibold">Pengampu</button>
                <button type="button" wire:click="setTab('schedule')" class="{{ $tab === 'schedule' ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-700' }} rounded-lg px-3 py-2 text-sm font-semibold">Jadwal</button>
            </div>
        </div>

        <div class="p-5">
            @if ($tab === 'students')
                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @forelse ($classroom->students as $student)
                        <div class="rounded-xl border border-slate-200 p-3">
                            <div class="font-semibold text-slate-900">{{ $student->full_name }}</div>
                            <div class="text-xs text-slate-500">{{ $student->nis }}</div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada siswa aktif di kelas ini.</p>
                    @endforelse
                </div>
            @elseif ($tab === 'teachers')
                <div class="space-y-3">
                    @forelse ($classroom->teachingAssignments as $assignment)
                        <div class="rounded-xl border border-slate-200 p-4">
                            <div class="font-semibold text-slate-900">{{ $assignment->subject?->name }}</div>
                            <div class="mt-2 text-sm text-slate-600">
                                {{ $assignment->teachers->where('status', 'ACTIVE')->map(fn ($row) => $row->teacher?->full_name.' ('.$row->role.')')->filter()->implode(', ') ?: 'Belum ada guru' }}
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada assignment mapel. Tambahkan offering mapel dulu.</p>
                    @endforelse
                </div>
            @else
                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @forelse ($classroom->scheduleEntries->sortBy(fn ($entry) => $entry->timeSlot?->day_of_week.$entry->timeSlot?->start_time) as $entry)
                        <div class="rounded-xl border border-slate-200 p-4">
                            <div class="text-xs font-semibold uppercase tracking-wide text-emerald-700">{{ app(\App\Services\AcademicPlanningService::class)->dayLabel((string) $entry->timeSlot?->day_of_week) }} · {{ substr((string) $entry->timeSlot?->start_time, 0, 5) }}-{{ substr((string) $entry->timeSlot?->end_time, 0, 5) }}</div>
                            <div class="mt-2 font-semibold text-slate-900">{{ $entry->teachingAssignment?->subject?->name }}</div>
                            <div class="text-sm text-slate-600">{{ $entry->teachingAssignment?->teachers?->where('status', 'ACTIVE')->map(fn ($row) => $row->teacher?->full_name)->filter()->implode(', ') }}</div>
                            <div class="mt-1 text-xs text-slate-500">{{ $entry->room?->name ?? 'Tanpa ruang' }}</div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada jadwal untuk kelas ini.</p>
                    @endforelse
                </div>
            @endif
        </div>
    </div>
</div>
