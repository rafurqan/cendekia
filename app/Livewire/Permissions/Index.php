<?php

namespace App\Livewire\Permissions;

use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Repositories\PermissionRepository;
use App\Support\RbacRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $search = '';

    public string $groupFilter = '';

    public function mount(): void
    {
        Gate::authorize(PermissionName::PermissionsView->value);

        $this->initializePerPage();
    }

    public function render(): View
    {
        $permissionResult = app(PermissionRepository::class)->paginateForCatalog(
            search: $this->search,
            group: $this->groupFilter,
            page: $this->getPage(),
            perPage: $this->perPage,
        );

        return view('livewire.permissions.index', [
            'permissionResult' => $permissionResult,
            'groupOptions' => collect(RbacRegistry::permissions())
                ->map(fn (string $permission): string => Str::before($permission, '.'))
                ->unique()
                ->sort()
                ->values()
                ->all(),
            'perPageOptions' => $this->perPageOptions(),
        ]);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingGroupFilter(): void
    {
        $this->resetPage();
    }
}
