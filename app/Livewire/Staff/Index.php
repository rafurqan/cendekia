<?php

namespace App\Livewire\Staff;

use App\Enums\PermissionName;
use App\Enums\UserStatus;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\StaffInstitution;
use App\Models\StaffProfile;
use App\Models\StaffType;
use App\Repositories\StaffProfileRepository;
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

    public string $staffTypeFilter = '';

    public function mount(): void
    {
        Gate::authorize(PermissionName::StaffView->value);

        $this->initializePerPage();
    }

    public function render(): View
    {
        $staffResult = app(StaffProfileRepository::class)->paginateForManagement(
            search: $this->search,
            status: $this->statusFilter,
            institutionId: $this->institutionFilter,
            staffTypeId: $this->staffTypeFilter,
            page: $this->getPage(),
            perPage: $this->perPage,
        );

        return view('livewire.staff.index', [
            'staffResult' => $staffResult,
            'institutions' => StaffInstitution::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'staffTypes' => StaffType::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'statusOptions' => [
                UserStatus::Active->value => 'Aktif',
                UserStatus::Inactive->value => 'Tidak aktif',
                UserStatus::Suspended->value => 'Ditangguhkan',
            ],
            'perPageOptions' => $this->perPageOptions(),
            'stats' => [
                'total' => StaffProfile::query()->count(),
                'active' => StaffProfile::query()->where('status', UserStatus::Active->value)->count(),
                'linked_users' => StaffProfile::query()->whereHas('user')->count(),
                'card_assigned' => StaffProfile::query()->whereHas('memberCard')->count(),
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

    public function updatingStaffTypeFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->statusFilter = '';
        $this->institutionFilter = '';
        $this->staffTypeFilter = '';
        $this->resetPage();
    }

    protected function tableLoadingTargets(): string
    {
        return 'search,statusFilter,institutionFilter,staffTypeFilter,perPage,gotoPage,nextPage,previousPage,resetFilters';
    }
}
