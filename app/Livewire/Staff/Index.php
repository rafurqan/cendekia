<?php

namespace App\Livewire\Staff;

use App\Enums\PermissionName;
use App\Enums\UserStatus;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Livewire\Concerns\ScopesInstitutionAccess;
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
    use ScopesInstitutionAccess;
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
        $institutionId = $this->effectiveInstitutionFilter($this->institutionFilter);

        $staffResult = app(StaffProfileRepository::class)->paginateForManagement(
            search: $this->search,
            status: $this->statusFilter,
            institutionId: $institutionId,
            staffTypeId: $this->staffTypeFilter,
            page: $this->getPage(),
            perPage: $this->perPage,
        );

        return view('livewire.staff.index', [
            'staffResult' => $staffResult,
            'institutions' => $this->institutionOptions(),
            'staffTypes' => StaffType::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'statusOptions' => [
                UserStatus::Active->value => 'Aktif',
                UserStatus::Inactive->value => 'Tidak aktif',
                UserStatus::Suspended->value => 'Ditangguhkan',
            ],
            'perPageOptions' => $this->perPageOptions(),
            'stats' => [
                'total' => $this->institutionScopedCount(StaffProfile::class),
                'active' => $this->institutionScopedCount(StaffProfile::class, fn ($query) => $query->where('status', UserStatus::Active->value)),
                'linked_users' => $this->institutionScopedCount(StaffProfile::class, fn ($query) => $query->whereHas('user')),
                'card_assigned' => $this->institutionScopedCount(StaffProfile::class, fn ($query) => $query->whereHas('memberCard')),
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
