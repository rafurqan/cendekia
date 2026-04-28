<?php

namespace App\Livewire\Students;

use App\Enums\PermissionName;
use App\Enums\UserStatus;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\AcademicYear;
use App\Models\GradeLevel;
use App\Models\StaffInstitution;
use App\Models\Student;
use App\Repositories\StudentRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use InteractsWithPerPage;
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
        $studentResult = app(StudentRepository::class)->paginateForManagement(
            search: $this->search,
            status: $this->statusFilter,
            institutionId: $this->institutionFilter,
            academicYearId: $this->academicYearFilter,
            gradeLevelId: $this->gradeLevelFilter,
            page: $this->getPage(),
            perPage: $this->perPage,
        );

        return view('livewire.students.index', [
            'studentResult' => $studentResult,
            'institutions' => StaffInstitution::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'gradeLevels' => GradeLevel::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'statusOptions' => [
                UserStatus::Active->value => 'Aktif',
                UserStatus::Inactive->value => 'Tidak aktif',
                UserStatus::Suspended->value => 'Ditangguhkan',
            ],
            'perPageOptions' => $this->perPageOptions(),
            'stats' => [
                'total' => Student::query()->count(),
                'active' => Student::query()->where('status', UserStatus::Active->value)->count(),
                'guardian_assigned' => Student::query()->whereHas('guardians')->count(),
                'card_assigned' => Student::query()->whereHas('memberCard')->count(),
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
