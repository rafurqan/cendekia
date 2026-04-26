<?php

namespace App\Livewire\Academic;

use App\Enums\PermissionName;
use App\Models\AcademicYear;
use App\Models\Classroom;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class ClassIndex extends Component
{
    public string $academicYearFilter = '';

    public function mount(): void
    {
        Gate::authorize(PermissionName::AcademicView->value);

        $this->academicYearFilter = (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? '');
    }

    public function render(): View
    {
        $classrooms = Classroom::query()
            ->with(['academicYear', 'gradeLevel', 'major'])
            ->withCount(['students', 'schedules'])
            ->when($this->academicYearFilter !== '', fn (Builder $query) => $query->where('academic_year_id', $this->academicYearFilter))
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('livewire.academic.class-index', [
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'stats' => [
                'total' => $classrooms->count(),
                'students' => $classrooms->sum('students_count'),
                'schedules' => $classrooms->sum('schedules_count'),
                'grade_levels' => $classrooms->pluck('grade_level_id')->filter()->unique()->count(),
                'majors' => $classrooms->pluck('major_id')->filter()->unique()->count(),
            ],
            'classroomRows' => $classrooms,
        ]);
    }

    public function resetFilters(): void
    {
        $this->academicYearFilter = (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? '');
    }
}
