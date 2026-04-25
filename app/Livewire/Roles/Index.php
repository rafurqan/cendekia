<?php

namespace App\Livewire\Roles;

use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Repositories\RoleRepository;
use App\Services\RoleManagementService;
use App\Support\RbacRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

class Index extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $search = '';

    public ?string $editingRoleName = null;

    public string $name = '';

    /**
     * @var array<int, string>
     */
    public array $selectedPermissions = [];

    public bool $isLockedRole = false;

    public function mount(): void
    {
        Gate::authorize(PermissionName::RolesView->value);

        $this->initializePerPage();
    }

    public function render(): View
    {
        $roleResult = app(RoleRepository::class)->paginateForManagement(
            search: $this->search,
            page: $this->getPage(),
            perPage: $this->perPage,
        );

        return view('livewire.roles.index', [
            'roleResult' => $roleResult,
            'permissionGroups' => collect(RbacRegistry::permissions())
                ->groupBy(fn (string $permission): string => Str::before($permission, '.'))
                ->all(),
            'perPageOptions' => $this->perPageOptions(),
        ]);
    }

    public function createRole(): void
    {
        Gate::authorize(PermissionName::RolesCreate->value);

        $this->resetForm();
    }

    public function editRole(string $roleName): void
    {
        Gate::authorize(PermissionName::RolesUpdate->value);

        $result = app(RoleRepository::class)->findByName($roleName);
        /** @var Role $role */
        $role = $result->data() ?? abort(404);

        $this->editingRoleName = $role->name;
        $this->name = $role->name;
        $this->selectedPermissions = $role->permissions->pluck('name')->sort()->values()->all();
        $this->isLockedRole = app(RoleManagementService::class)->isLocked($role);
        $this->resetErrorBag();
    }

    public function save(): void
    {
        Gate::authorize($this->editingRoleName ? PermissionName::RolesUpdate->value : PermissionName::RolesCreate->value);
        Gate::authorize(PermissionName::RolesAssign->value);

        $validated = $this->validate($this->rules());

        if ($this->editingRoleName) {
            $roleResult = app(RoleRepository::class)->findByName($this->editingRoleName);
            /** @var Role $role */
            $role = $roleResult->data() ?? abort(404);

            app(RoleManagementService::class)->update($role, $validated);

            session()->flash('status', __('Role berhasil diperbarui.'));
        } else {
            app(RoleManagementService::class)->create($validated);

            session()->flash('status', __('Role baru berhasil dibuat.'));
        }

        $this->resetForm();
        $this->resetPage();
    }

    public function cancelEditing(): void
    {
        $this->resetForm();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique('roles', 'name')->ignore($this->editingRoleName, 'name'),
            ],
            'selectedPermissions' => ['array'],
            'selectedPermissions.*' => ['string', Rule::in(RbacRegistry::permissions())],
        ];
    }

    protected function resetForm(): void
    {
        $this->editingRoleName = null;
        $this->name = '';
        $this->selectedPermissions = [];
        $this->isLockedRole = false;
        $this->resetErrorBag();
    }
}
