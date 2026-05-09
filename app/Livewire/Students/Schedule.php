<?php

namespace App\Livewire\Students;

use App\Enums\PermissionName;
use App\Models\Student;
use App\Services\RecordAccessService;
use App\Services\StudentScheduleService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Schedule extends Component
{
    public ?string $studentId = null;

    public string $periodFilter = '';

    public string $mode = 'weekly';

    public function mount(?Student $student = null): void
    {
        if ($student instanceof Student) {
            Gate::authorize(PermissionName::StudentsView->value);
            abort_unless(app(RecordAccessService::class)->canViewStudent(Auth::user(), $student), 403);

            $this->studentId = (string) $student->id;

            return;
        }

        $profile = Auth::user()?->profileable;

        if ($profile instanceof Student) {
            $this->studentId = (string) $profile->id;
        }
    }

    public function setMode(string $mode): void
    {
        if (! in_array($mode, ['weekly', 'today'], true)) {
            return;
        }

        $this->mode = $mode;
    }

    public function render(StudentScheduleService $service): View
    {
        $student = $this->student();
        $periods = $student ? $service->periodOptions($student) : collect();

        if ($this->periodFilter === '' && $periods->isNotEmpty()) {
            $this->periodFilter = (string) ($periods->firstWhere('is_active', true)?->id ?? $periods->first()->id);
        }

        $enrollment = $student ? $service->activeEnrollment($student, $this->periodFilter) : null;
        $scheduleRows = $student ? $service->scheduleForStudent($student, $this->periodFilter) : collect();
        $groupedSchedule = $this->groupScheduleByDay($scheduleRows, $service);

        return view('livewire.students.schedule', [
            'student' => $student,
            'periods' => $periods,
            'enrollment' => $enrollment,
            'scheduleRows' => $scheduleRows,
            'groupedSchedule' => $groupedSchedule,
            'todayRows' => $this->todayRows($scheduleRows),
        ]);
    }

    protected function student(): ?Student
    {
        if (blank($this->studentId)) {
            return null;
        }

        return Student::query()
            ->with(['institution', 'academicYear', 'gradeLevel', 'major', 'classroom'])
            ->find($this->studentId);
    }

    /**
     * @param  Collection<int, mixed>  $scheduleRows
     * @return Collection<string, array{label: string, rows: Collection<int, mixed>}>
     */
    protected function groupScheduleByDay(Collection $scheduleRows, StudentScheduleService $service): Collection
    {
        return $scheduleRows
            ->groupBy(fn ($entry): string => (string) $entry->timeSlot?->day_of_week)
            ->sortKeysUsing(fn (string $left, string $right): int => $service->dayOrder($left) <=> $service->dayOrder($right))
            ->map(fn (Collection $rows, string $dayCode): array => [
                'label' => $service->dayLabel($dayCode),
                'rows' => $rows,
            ]);
    }

    /**
     * @param  Collection<int, mixed>  $scheduleRows
     * @return Collection<int, mixed>
     */
    protected function todayRows(Collection $scheduleRows): Collection
    {
        $dayCode = match ((int) now()->isoWeekday()) {
            1 => 'MON',
            2 => 'TUE',
            3 => 'WED',
            4 => 'THU',
            5 => 'FRI',
            6 => 'SAT',
            7 => 'SUN',
            default => 'MON',
        };

        return $scheduleRows
            ->filter(fn ($entry): bool => $entry->timeSlot?->day_of_week === $dayCode)
            ->values();
    }
}
