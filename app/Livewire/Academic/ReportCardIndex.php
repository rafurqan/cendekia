<?php

namespace App\Livewire\Academic;

use App\Enums\AcademicReportStatus;
use App\Enums\PermissionName;
use App\Models\AcademicReportCard;
use App\Models\AcademicYear;
use App\Models\Classroom;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class ReportCardIndex extends Component
{
    public string $academicYearFilter = '';

    public string $classroomFilter = '';

    public string $statusFilter = '';

    public string $termFilter = '';

    public function mount(): void
    {
        Gate::authorize(PermissionName::AcademicView->value);

        $this->academicYearFilter = (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? '');
    }

    public function render(): View
    {
        $reports = $this->reportQuery()
            ->with(['institution', 'academicYear', 'classroom', 'student', 'homeroomTeacher'])
            ->orderBy('term')
            ->orderByDesc('average_score')
            ->get();

        return view('livewire.academic.report-card-index', [
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'classrooms' => $this->classrooms(),
            'statusOptions' => AcademicReportStatus::cases(),
            'termOptions' => AcademicReportCard::query()->select('term')->distinct()->orderBy('term')->pluck('term'),
            'stats' => [
                'total' => $reports->count(),
                'draft' => $reports->where('status', AcademicReportStatus::Draft)->count(),
                'reviewed' => $reports->where('status', AcademicReportStatus::Reviewed)->count(),
                'published' => $reports->where('status', AcademicReportStatus::Published)->count(),
                'average_score' => round((float) $reports->avg('average_score'), 2),
            ],
            'reportRows' => $reports,
        ]);
    }

    public function updatingAcademicYearFilter(): void
    {
        $this->classroomFilter = '';
    }

    public function resetFilters(): void
    {
        $this->academicYearFilter = (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? '');
        $this->classroomFilter = '';
        $this->statusFilter = '';
        $this->termFilter = '';
    }

    protected function reportQuery(): Builder
    {
        return AcademicReportCard::query()
            ->when($this->academicYearFilter !== '', fn (Builder $query) => $query->where('academic_year_id', $this->academicYearFilter))
            ->when($this->classroomFilter !== '', fn (Builder $query) => $query->where('classroom_id', $this->classroomFilter))
            ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('status', $this->statusFilter))
            ->when($this->termFilter !== '', fn (Builder $query) => $query->where('term', $this->termFilter));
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
}
