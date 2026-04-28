<?php

namespace App\Livewire\Academic;

use App\Enums\AcademicAssignmentStatus;
use App\Enums\PermissionName;
use App\Models\AcademicAssignment;
use App\Models\AcademicSubject;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\StaffInstitution;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class AssignmentIndex extends Component
{
    public string $institutionFilter = '';

    public string $academicYearFilter = '';

    public string $classroomFilter = '';

    public string $subjectFilter = '';

    public string $statusFilter = '';

    public function mount(): void
    {
        Gate::authorize(PermissionName::AcademicView->value);

        $this->academicYearFilter = (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? '');
    }

    public function render(): View
    {
        $assignments = $this->assignmentQuery()
            ->with(['institution', 'academicYear', 'classroom', 'subject', 'teacher'])
            ->orderByRaw('due_at is null')
            ->orderBy('due_at')
            ->orderBy('title')
            ->get();

        return view('livewire.academic.assignment-index', [
            'institutions' => StaffInstitution::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'classrooms' => $this->classrooms(),
            'subjects' => AcademicSubject::query()
                ->active()
                ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'statusOptions' => AcademicAssignmentStatus::cases(),
            'stats' => [
                'total' => $assignments->count(),
                'assigned' => $assignments->where('status', AcademicAssignmentStatus::Assigned)->count(),
                'reviewing' => $assignments->where('status', AcademicAssignmentStatus::Reviewing)->count(),
                'graded' => $assignments->where('status', AcademicAssignmentStatus::Graded)->count(),
                'submissions' => $assignments->sum('submission_count'),
            ],
            'assignmentRows' => $assignments,
        ]);
    }

    public function updatingAcademicYearFilter(): void
    {
        $this->classroomFilter = '';
    }

    public function updatingInstitutionFilter(): void
    {
        $this->classroomFilter = '';
        $this->subjectFilter = '';
    }

    public function resetFilters(): void
    {
        $this->institutionFilter = '';
        $this->academicYearFilter = (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? '');
        $this->classroomFilter = '';
        $this->subjectFilter = '';
        $this->statusFilter = '';
    }

    protected function assignmentQuery(): Builder
    {
        return AcademicAssignment::query()
            ->active()
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->when($this->academicYearFilter !== '', fn (Builder $query) => $query->where('academic_year_id', $this->academicYearFilter))
            ->when($this->classroomFilter !== '', fn (Builder $query) => $query->where('classroom_id', $this->classroomFilter))
            ->when($this->subjectFilter !== '', fn (Builder $query) => $query->where('academic_subject_id', $this->subjectFilter))
            ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('status', $this->statusFilter));
    }

    protected function classrooms()
    {
        return Classroom::query()
            ->with(['institution', 'template', 'academicYear', 'gradeLevel', 'major'])
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->when($this->academicYearFilter !== '', fn (Builder $query) => $query->where('academic_year_id', $this->academicYearFilter))
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }
}
