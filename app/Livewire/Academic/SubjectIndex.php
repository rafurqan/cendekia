<?php

namespace App\Livewire\Academic;

use App\Enums\PermissionName;
use App\Models\AcademicSubject;
use App\Models\GradeLevel;
use App\Models\Major;
use App\Models\StaffInstitution;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class SubjectIndex extends Component
{
    public string $institutionFilter = '';

    public string $gradeLevelFilter = '';

    public string $majorFilter = '';

    public function mount(): void
    {
        Gate::authorize(PermissionName::AcademicView->value);
    }

    public function render(): View
    {
        $subjects = AcademicSubject::query()
            ->with(['institution', 'gradeLevel', 'major'])
            ->withCount('schedules')
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->when($this->gradeLevelFilter !== '', fn (Builder $query) => $query->where('grade_level_id', $this->gradeLevelFilter))
            ->when($this->majorFilter !== '', fn (Builder $query) => $query->where('major_id', $this->majorFilter))
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('livewire.academic.subject-index', [
            'institutions' => StaffInstitution::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'gradeLevels' => GradeLevel::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'majors' => Major::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'stats' => [
                'total' => $subjects->count(),
                'weekly_hours' => $subjects->sum('weekly_hours'),
                'schedules' => $subjects->sum('schedules_count'),
                'institutions' => $subjects->pluck('institution_id')->filter()->unique()->count(),
                'grade_levels' => $subjects->pluck('grade_level_id')->filter()->unique()->count(),
            ],
            'subjectRows' => $subjects,
        ]);
    }

    public function resetFilters(): void
    {
        $this->institutionFilter = '';
        $this->gradeLevelFilter = '';
        $this->majorFilter = '';
    }
}
