<?php

namespace App\Livewire\Teachers;

use App\Enums\PermissionName;
use App\Enums\UserStatus;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\StaffInstitution;
use App\Models\Teacher;
use App\Models\TeacherType;
use App\Repositories\TeacherRepository;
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

    public string $teacherTypeFilter = '';

    public function mount(): void
    {
        Gate::authorize(PermissionName::TeachersView->value);

        $this->initializePerPage();
    }

    public function render(): View
    {
        $teacherResult = app(TeacherRepository::class)->paginateForManagement(
            search: $this->search,
            status: $this->statusFilter,
            institutionId: $this->institutionFilter,
            teacherTypeId: $this->teacherTypeFilter,
            page: $this->getPage(),
            perPage: $this->perPage,
        );

        return view('livewire.teachers.index', [
            'teacherResult' => $teacherResult,
            'institutions' => StaffInstitution::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'teacherTypes' => TeacherType::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'statusOptions' => [
                UserStatus::Active->value => 'Aktif',
                UserStatus::Inactive->value => 'Tidak aktif',
                UserStatus::Suspended->value => 'Ditangguhkan',
            ],
            'perPageOptions' => $this->perPageOptions(),
            'stats' => [
                'total' => Teacher::query()->count(),
                'active' => Teacher::query()->where('status', UserStatus::Active->value)->count(),
                'linked_users' => Teacher::query()->whereHas('user')->count(),
                'card_assigned' => Teacher::query()->whereHas('memberCard')->count(),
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

    public function updatingTeacherTypeFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->statusFilter = '';
        $this->institutionFilter = '';
        $this->teacherTypeFilter = '';
        $this->resetPage();
    }

    protected function tableLoadingTargets(): string
    {
        return 'search,statusFilter,institutionFilter,teacherTypeFilter,perPage,gotoPage,nextPage,previousPage,resetFilters';
    }
}
