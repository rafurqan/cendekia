<?php

namespace App\Services;

use App\Models\AcademicPeriod;
use App\Models\Classroom;
use App\Models\ScheduleEntry;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Collection;

class AcademicScheduleQueryService
{
    /**
     * @return Collection<int, ScheduleEntry>
     */
    public function forStudent(Student $student, ?string $periodId = null): Collection
    {
        return app(StudentScheduleService::class)->scheduleForStudent($student, $periodId);
    }

    /**
     * @return Collection<int, ScheduleEntry>
     */
    public function forTeacher(Teacher $teacher, ?string $periodId = null, bool $leadOnly = false): Collection
    {
        return $this->baseQuery($periodId)
            ->whereHas('teachingAssignment.teachers', function ($query) use ($teacher, $leadOnly): void {
                $query
                    ->where('teacher_id', $teacher->id)
                    ->where('status', 'ACTIVE');

                if ($leadOnly) {
                    $query->where('role', 'LEAD');
                }
            })
            ->get()
            ->sortBy($this->sortCallbacks())
            ->values();
    }

    /**
     * @return Collection<int, ScheduleEntry>
     */
    public function forClassroom(Classroom $classroom, ?string $periodId = null): Collection
    {
        return $this->baseQuery($periodId ?: $classroom->academic_period_id)
            ->where('classroom_id', $classroom->id)
            ->get()
            ->sortBy($this->sortCallbacks())
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeEntry(ScheduleEntry $entry): array
    {
        $planning = app(AcademicPlanningService::class);

        return [
            'id' => $entry->id,
            'period' => [
                'id' => $entry->academicPeriod?->id,
                'code' => $entry->academicPeriod?->code,
                'curriculum' => $entry->academicPeriod?->curriculum?->name,
            ],
            'classroom' => [
                'id' => $entry->classroom?->id,
                'name' => $entry->classroom?->name,
                'code' => $entry->classroom?->code,
            ],
            'subject' => [
                'id' => $entry->teachingAssignment?->subject?->id,
                'code' => $entry->teachingAssignment?->subject?->code,
                'name' => $entry->teachingAssignment?->subject?->name,
            ],
            'teachers' => $entry->teachingAssignment?->teachers
                ?->where('status', 'ACTIVE')
                ->map(fn ($teacherPivot): array => [
                    'id' => $teacherPivot->teacher?->id,
                    'name' => $teacherPivot->teacher?->full_name,
                    'role' => $teacherPivot->role,
                ])
                ->values()
                ->all() ?? [],
            'day' => [
                'code' => $entry->timeSlot?->day_of_week,
                'label' => $planning->dayLabel((string) $entry->timeSlot?->day_of_week),
            ],
            'time' => [
                'start' => substr((string) $entry->timeSlot?->start_time, 0, 5),
                'end' => substr((string) $entry->timeSlot?->end_time, 0, 5),
                'slot_number' => $entry->timeSlot?->slot_number,
            ],
            'room' => [
                'id' => $entry->room?->id,
                'name' => $entry->room?->name,
                'code' => $entry->room?->code,
            ],
        ];
    }

    /**
     * @return Collection<int, AcademicPeriod>
     */
    public function teacherPeriods(Teacher $teacher): Collection
    {
        $periodIds = ScheduleEntry::query()
            ->whereHas('teachingAssignment.teachers', fn ($query) => $query->where('teacher_id', $teacher->id)->where('status', 'ACTIVE'))
            ->pluck('academic_period_id')
            ->unique()
            ->values();

        return AcademicPeriod::query()
            ->with(['academicYear', 'academicTerm', 'curriculum'])
            ->whereIn('id', $periodIds)
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->get();
    }

    protected function baseQuery(?string $periodId = null)
    {
        return ScheduleEntry::query()
            ->with([
                'academicPeriod.curriculum',
                'classroom.gradeLevel',
                'classroom.major',
                'teachingAssignment.subject',
                'teachingAssignment.teachers.teacher',
                'timeSlot',
                'room',
            ])
            ->where('is_active', true)
            ->when($periodId, fn ($query) => $query->where('academic_period_id', $periodId));
    }

    /**
     * @return array<int, callable>
     */
    protected function sortCallbacks(): array
    {
        return [
            fn (ScheduleEntry $entry): int => app(StudentScheduleService::class)->dayOrder((string) $entry->timeSlot?->day_of_week),
            fn (ScheduleEntry $entry): string => (string) $entry->timeSlot?->start_time,
        ];
    }
}
