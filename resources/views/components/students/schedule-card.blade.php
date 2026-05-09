@props(['entry'])

@php
    $assignment = $entry->teachingAssignment;
    $leadTeacher = $assignment?->teachers?->firstWhere('role', 'LEAD')?->teacher;
    $coTeachers = $assignment?->teachers?->where('role', '!=', 'LEAD')->pluck('teacher.full_name')->filter()->values();
@endphp

<article {{ $attributes->class('rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm') }}>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $entry->timeSlot?->timeRange() }}</p>
            <h5 class="mt-1 text-base font-semibold text-slate-900">{{ $assignment?->subject?->name ?? 'Mapel belum tersedia' }}</h5>
            <p class="mt-1 text-sm text-slate-500">
                {{ $leadTeacher?->full_name ?? 'Guru belum ditentukan' }}
                @if ($coTeachers?->isNotEmpty())
                    · CO: {{ $coTeachers->implode(', ') }}
                @endif
            </p>
        </div>

        <div class="rounded-xl bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-700">
            {{ $entry->room?->name ?? 'Ruang belum diatur' }}
        </div>
    </div>
</article>
