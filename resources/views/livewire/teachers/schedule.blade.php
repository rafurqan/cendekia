<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Jadwal Guru</h3>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $teacher?->full_name ?? 'Jadwal hanya tersedia untuk akun guru atau halaman detail guru.' }}
                </p>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row">
                <select wire:model.live="periodFilter" class="rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    @foreach ($periods as $period)
                        <option value="{{ $period->id }}">{{ $period->code }} · {{ $period->curriculum?->name }}</option>
                    @endforeach
                </select>
                <label class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700">
                    <input wire:model.live="leadOnly" type="checkbox" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-500">
                    Hanya LEAD
                </label>
            </div>
        </div>
    </div>

    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($entries as $entry)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wide text-emerald-700">
                    {{ app(\App\Services\AcademicPlanningService::class)->dayLabel((string) $entry->timeSlot?->day_of_week) }}
                    · {{ substr((string) $entry->timeSlot?->start_time, 0, 5) }}-{{ substr((string) $entry->timeSlot?->end_time, 0, 5) }}
                </div>
                <div class="mt-2 text-base font-semibold text-slate-900">{{ $entry->teachingAssignment?->subject?->name }}</div>
                <div class="mt-1 text-sm text-slate-600">{{ $entry->classroom?->name }} · {{ $entry->room?->name ?? 'Tanpa ruang' }}</div>
                <div class="mt-3 text-xs text-slate-500">
                    {{ $entry->teachingAssignment?->teachers?->where('teacher_id', $teacher?->id)->where('status', 'ACTIVE')->pluck('role')->implode(', ') }}
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500 md:col-span-2 xl:col-span-3">
                Belum ada jadwal guru pada periode ini.
            </div>
        @endforelse
    </div>
</div>
