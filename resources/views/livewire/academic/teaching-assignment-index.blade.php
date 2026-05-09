<div class="space-y-6">
    @if ($bannerMessage !== '')
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ $bannerMessage }}
        </div>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <h3 class="text-lg font-semibold text-slate-900">Penugasan Guru</h3>
                <p class="mt-1 text-sm text-slate-500">Atur pengampu mapel per kelas. Pergantian LEAD bersifat append-only: LEAD lama ditutup, LEAD baru dibuat sebagai riwayat baru.</p>
            </div>

            <div class="grid w-full gap-3 md:grid-cols-3 lg:max-w-3xl">
                <input wire:model.live.debounce.350ms="search" type="search" placeholder="Cari kelas, mapel, guru" class="rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                <select wire:model.live="periodFilter" class="rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua periode</option>
                    @foreach ($periods as $period)
                        <option value="{{ $period->id }}">{{ $period->code }} · {{ $period->curriculum?->name }}</option>
                    @endforeach
                </select>
                <select wire:model.live="classroomFilter" class="rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua kelas</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    @if ($canManage)
        <form wire:submit="assignTeacher" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="grid gap-4 lg:grid-cols-5">
                <div class="lg:col-span-2">
                    <label class="mb-2 block text-sm font-medium text-slate-700">Assignment *</label>
                    <select wire:model="teacherForm.teaching_assignment_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Pilih mapel kelas</option>
                        @foreach ($assignments as $assignment)
                            <option value="{{ $assignment->id }}">{{ $assignment->classroom?->name }} · {{ $assignment->subject?->name }}</option>
                        @endforeach
                    </select>
                    @error('teacherForm.teaching_assignment_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Guru *</label>
                    <select wire:model="teacherForm.teacher_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Pilih guru</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}">{{ $teacher->full_name }}</option>
                        @endforeach
                    </select>
                    @error('teacherForm.teacher_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Peran *</label>
                    <select wire:model="teacherForm.role" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="LEAD">LEAD</option>
                        <option value="CO_TEACHER">CO_TEACHER</option>
                        <option value="ASSISTANT">ASSISTANT</option>
                        <option value="SUBSTITUTE">SUBSTITUTE</option>
                    </select>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Mulai *</label>
                    <input wire:model="teacherForm.start_date" type="date" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                </div>
            </div>

            <div class="mt-4 flex justify-end">
                <x-admin.loading-button target="assignTeacher" type="submit">Simpan Pengampu</x-admin.loading-button>
            </div>
        </form>
    @endif

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3 text-left font-semibold">Kelas</th>
                    <th class="px-5 py-3 text-left font-semibold">Mapel</th>
                    <th class="px-5 py-3 text-left font-semibold">LEAD</th>
                    <th class="px-5 py-3 text-left font-semibold">CO/Assistant/Substitute</th>
                    <th class="px-5 py-3 text-left font-semibold">JP</th>
                    <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($assignments as $assignment)
                    @php
                        $activeTeachers = $assignment->teachers->where('status', 'ACTIVE');
                        $lead = $activeTeachers->firstWhere('role', 'LEAD');
                        $supportTeachers = $activeTeachers->where('role', '!=', 'LEAD');
                    @endphp
                    <tr>
                        <td class="px-5 py-4">
                            <div class="font-semibold text-slate-900">{{ $assignment->classroom?->name }}</div>
                            <div class="text-xs text-slate-500">{{ $assignment->academicPeriod?->code }}</div>
                        </td>
                        <td class="px-5 py-4">
                            <div class="font-semibold text-slate-900">{{ $assignment->subject?->name }}</div>
                            <div class="text-xs text-slate-500">{{ $assignment->subject?->code }}</div>
                        </td>
                        <td class="px-5 py-4 text-slate-700">{{ $lead?->teacher?->full_name ?? 'Belum ada LEAD' }}</td>
                        <td class="px-5 py-4 text-slate-600">
                            {{ $supportTeachers->map(fn ($row) => $row->teacher?->full_name.' ('.$row->role.')')->filter()->implode(', ') ?: '-' }}
                        </td>
                        <td class="px-5 py-4 text-slate-600">{{ number_format($assignment->weeklyJp(), 0, ',', '.') }} JP</td>
                        <td class="px-5 py-4 text-right">
                            @if ($canManage)
                                <button type="button" wire:click="selectAssignment('{{ $assignment->id }}')" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-emerald-300 hover:text-emerald-700">
                                    Atur Guru
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-8 text-center text-slate-500">Belum ada assignment mapel untuk filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="border-t border-slate-200 px-5 py-4">
            {{ $assignments->links() }}
        </div>
    </div>
</div>
