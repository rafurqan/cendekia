<?php

namespace App\Livewire\Academic;

use App\Enums\AcademicWeekday;
use App\Enums\PermissionName;
use App\Models\AcademicSchedule;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\StaffInstitution;
use App\Models\Teacher;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class ScheduleIndex extends Component
{
    public string $institutionFilter = '';

    public string $academicYearFilter = '';

    public string $classroomFilter = '';

    public string $teacherFilter = '';

    public string $dayFilter = '';

    public function mount(): void
    {
        Gate::authorize(PermissionName::AcademicView->value);

        $this->academicYearFilter = (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? '');
    }

    public function render(): View
    {
        $query = $this->scheduleQuery();
        $statsCollection = (clone $query)->get(['id', 'day_of_week', 'classroom_id', 'teacher_id', 'start_time', 'end_time']);

        return view('livewire.academic.schedule-index', [
            'institutions' => StaffInstitution::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'classrooms' => $this->classrooms(),
            'teachers' => $this->teachers(),
            'dayOptions' => AcademicWeekday::options(),
            'stats' => $this->stats($statsCollection),
            'scheduleRows' => (clone $query)
                ->with(['institution', 'academicYear', 'classroom.gradeLevel', 'classroom.major', 'subject', 'teacher'])
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->orderBy('sort_order')
                ->limit(120)
                ->get(),
        ]);
    }

    public function updatingAcademicYearFilter(): void
    {
        $this->classroomFilter = '';
    }

    public function resetFilters(): void
    {
        $this->institutionFilter = '';
        $this->academicYearFilter = (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? '');
        $this->classroomFilter = '';
        $this->teacherFilter = '';
        $this->dayFilter = '';
    }

    protected function scheduleQuery(): Builder
    {
        return AcademicSchedule::query()
            ->active()
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->when($this->academicYearFilter !== '', fn (Builder $query) => $query->where('academic_year_id', $this->academicYearFilter))
            ->when($this->classroomFilter !== '', fn (Builder $query) => $query->where('classroom_id', $this->classroomFilter))
            ->when($this->teacherFilter !== '', fn (Builder $query) => $query->where('teacher_id', $this->teacherFilter))
            ->when($this->dayFilter !== '', fn (Builder $query) => $query->where('day_of_week', (int) $this->dayFilter));
    }

    protected function classrooms()
    {
        return Classroom::query()
            ->with(['academicYear', 'gradeLevel', 'major'])
            ->when($this->academicYearFilter !== '', fn (Builder $query) => $query->where('academic_year_id', $this->academicYearFilter))
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    protected function teachers()
    {
        return Teacher::query()
            ->with('institution')
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->orderBy('full_name')
            ->get();
    }

    /**
     * @param  Collection<int, AcademicSchedule>  $schedules
     * @return array{total: int, classrooms: int, teachers: int, days: int, weekly_minutes: int}
     */
    protected function stats(Collection $schedules): array
    {
        return [
            'total' => $schedules->count(),
            'classrooms' => $schedules->pluck('classroom_id')->filter()->unique()->count(),
            'teachers' => $schedules->pluck('teacher_id')->filter()->unique()->count(),
            'days' => $schedules->pluck('day_of_week')->map(fn (AcademicWeekday $day): int => $day->value)->unique()->count(),
            'weekly_minutes' => $schedules->sum(fn (AcademicSchedule $schedule): int => $schedule->durationMinutes()),
        ];
    }
}
