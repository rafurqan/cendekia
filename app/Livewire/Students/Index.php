<?php

namespace App\Livewire\Students;

use App\Enums\PermissionName;
use App\Enums\UserStatus;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Livewire\Concerns\ScopesInstitutionAccess;
use App\Models\AcademicYear;
use App\Models\GradeLevel;
use App\Models\Student;
use App\Repositories\StudentRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use InteractsWithPerPage;
    use ScopesInstitutionAccess;
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $institutionFilter = '';

    public string $academicYearFilter = '';

    public string $gradeLevelFilter = '';

    public function mount(): void
    {
        Gate::authorize(PermissionName::StudentsView->value);

        $this->initializePerPage();
    }

    public function render(): View
    {
        $institutionId = $this->effectiveInstitutionFilter($this->institutionFilter);

        $studentResult = app(StudentRepository::class)->paginateForManagement(
            search: $this->search,
            status: $this->statusFilter,
            institutionId: $institutionId,
            academicYearId: $this->academicYearFilter,
            gradeLevelId: $this->gradeLevelFilter,
            page: $this->getPage(),
            perPage: $this->perPage,
        );

        return view('livewire.students.index', [
            'studentResult' => $studentResult,
            'institutions' => $this->institutionOptions(),
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'gradeLevels' => GradeLevel::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'statusOptions' => [
                UserStatus::Active->value => 'Aktif',
                UserStatus::Inactive->value => 'Tidak aktif',
                UserStatus::Suspended->value => 'Ditangguhkan',
            ],
            'perPageOptions' => $this->perPageOptions(),
            'stats' => [
                'total' => $this->institutionScopedCount(Student::class),
                'active' => $this->institutionScopedCount(Student::class, fn ($query) => $query->where('status', UserStatus::Active->value)),
                'guardian_assigned' => $this->institutionScopedCount(Student::class, fn ($query) => $query->whereHas('guardians')),
                'card_assigned' => $this->institutionScopedCount(Student::class, fn ($query) => $query->whereHas('memberCard')),
            ],
            'tableLoadingTargets' => $this->tableLoadingTargets(),
        ]);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingInstitutionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingAcademicYearFilter(): void
    {
        $this->resetPage();
    }

    public function updatingGradeLevelFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->statusFilter = '';
        $this->institutionFilter = '';
        $this->academicYearFilter = '';
        $this->gradeLevelFilter = '';
        $this->resetPage();
    }

    protected function tableLoadingTargets(): string
    {
        return 'search,statusFilter,institutionFilter,academicYearFilter,gradeLevelFilter,perPage,gotoPage,nextPage,previousPage,resetFilters';
    }
}
