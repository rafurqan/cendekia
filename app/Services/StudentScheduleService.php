<?php

namespace App\Services;

use App\Models\AcademicPeriod;
use App\Models\Classroom;
use App\Models\ScheduleEntry;
use App\Models\Student;
use App\Models\StudentClassroomAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class StudentScheduleService
{
    /**
     * @return Collection<int, AcademicPeriod>
     */
    public function periodOptions(Student $student): Collection
    {
        $periodIds = StudentClassroomAssignment::query()
            ->where('student_id', $student->id)
            ->whereNotNull('academic_period_id')
            ->pluck('academic_period_id')
            ->unique()
            ->values();

        return AcademicPeriod::query()
            ->with(['institution', 'academicYear', 'academicTerm', 'curriculum'])
            ->where(function (Builder $query) use ($student, $periodIds): void {
                if ($periodIds->isNotEmpty()) {
                    $query->whereIn('id', $periodIds);
                }

                if ($student->institution_id !== null) {
                    $query->orWhere(function (Builder $periodQuery) use ($student): void {
                        $periodQuery
                            ->where('institution_id', $student->institution_id)
                            ->where('is_active', true);
                    });
                }
            })
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->get();
    }

    public function activeEnrollment(Student $student, ?string $periodId = null): ?StudentClassroomAssignment
    {
        $query = StudentClassroomAssignment::query()
            ->with(['classroom.academicPeriod.curriculum', 'classroom.gradeLevel', 'classroom.major', 'academicPeriod.curriculum'])
            ->where('student_id', $student->id)
            ->where(function (Builder $query): void {
                $query->where('status', 'ACTIVE')->orWhere('is_active', true);
            });

        if (filled($periodId)) {
            $query->where('academic_period_id', $periodId);
        }

        $enrollment = $query
            ->orderByDesc('is_active')
            ->orderByDesc('started_at')
            ->first();

        if ($enrollment instanceof StudentClassroomAssignment) {
            return $enrollment;
        }

        if (blank($student->classroom_id)) {
            return null;
        }

        $classroom = Classroom::query()->with(['academicPeriod.curriculum', 'gradeLevel', 'major'])->find($student->classroom_id);

        if (! $classroom instanceof Classroom) {
            return null;
        }

        return new StudentClassroomAssignment([
            'student_id' => $student->id,
            'institution_id' => $student->institution_id,
            'academic_year_id' => $student->academic_year_id,
            'academic_period_id' => $classroom->academic_period_id,
            'classroom_id' => $classroom->id,
            'status' => 'ACTIVE',
            'is_active' => true,
        ]);
    }

    /**
     * @return Collection<int, ScheduleEntry>
     */
    public function scheduleForStudent(Student $student, ?string $periodId = null): Collection
    {
        $enrollment = $this->activeEnrollment($student, $periodId);

        if (! $enrollment instanceof StudentClassroomAssignment || blank($enrollment->classroom_id)) {
            return collect();
        }

        $periodId = $periodId ?: (string) $enrollment->academic_period_id;

        if (blank($periodId)) {
            return collect();
        }

        return ScheduleEntry::query()
            ->with([
                'academicPeriod.curriculum',
                'classroom',
                'teachingAssignment.subject',
                'teachingAssignment.teachers.teacher',
                'timeSlot',
                'room',
            ])
            ->where('academic_period_id', $periodId)
            ->where('classroom_id', $enrollment->classroom_id)
            ->where('is_active', true)
            ->get()
            ->sortBy([
                fn (ScheduleEntry $entry): int => $this->dayOrder((string) $entry->timeSlot?->day_of_week),
                fn (ScheduleEntry $entry): string => (string) $entry->timeSlot?->start_time,
            ])
            ->values();
    }

    public function dayLabel(string $dayCode): string
    {
        return app(AcademicPlanningService::class)->dayLabel($dayCode);
    }

    public function dayOrder(string $dayCode): int
    {
        return match ($dayCode) {
            'MON' => 1,
            'TUE' => 2,
            'WED' => 3,
            'THU' => 4,
            'FRI' => 5,
            'SAT' => 6,
            'SUN' => 7,
            default => 99,
        };
    }
}
