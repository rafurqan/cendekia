<?php

namespace App\Livewire\Users;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\UserManagementService;
use App\Support\RbacRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $roleFilter = '';

    public ?string $editingUserId = null;

    public string $name = '';

    public string $email = '';

    public string $role = '';

    public string $status = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        Gate::authorize(PermissionName::UsersView->value);

        $this->initializePerPage();
        $this->resetForm();
    }

    public function render(): View
    {
        $userResult = app(UserRepository::class)->paginateForManagement(
            search: $this->search,
            status: $this->statusFilter,
            role: $this->roleFilter,
            page: $this->getPage(),
            perPage: $this->perPage,
        );

        return view('livewire.users.index', [
            'userResult' => $userResult,
            'roles' => RbacRegistry::roleNames(),
            'statusOptions' => [
                UserStatus::Active->value => 'Aktif',
                UserStatus::Inactive->value => 'Tidak aktif',
                UserStatus::Suspended->value => 'Ditangguhkan',
            ],
            'perPageOptions' => $this->perPageOptions(),
            'stats' => [
                'total' => User::query()->count(),
                'active' => User::query()->where('status', UserStatus::Active->value)->count(),
                'must_change_password' => User::query()->where('must_change_password', true)->count(),
            ],
        ]);
    }

    public function createUser(): void
    {
        Gate::authorize(PermissionName::UsersCreate->value);

        $this->resetForm();
    }

    public function editUser(string $userId): void
    {
        Gate::authorize(PermissionName::UsersUpdate->value);

        $userResult = app(UserRepository::class)->findById($userId);
        /** @var User $user */
        $user = $userResult->data() ?? abort(404);

        $this->editingUserId = $user->getKey();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->roles->first()?->name ?? RoleName::Staff->value;
        $this->status = $user->status->value;
        $this->reset('password', 'password_confirmation');
        $this->resetErrorBag();
    }

    public function save(): void
    {
        $user = null;

        if ($this->editingUserId) {
            $userResult = app(UserRepository::class)->findById($this->editingUserId);
            /** @var User|null $user */
            $user = $userResult->data();

            if (! $user) {
                abort(404);
            }
        }

        Gate::authorize($user ? PermissionName::UsersUpdate->value : PermissionName::UsersCreate->value);

        $roleChanged = ! $user || $this->role !== ($user->roles->first()?->name ?? null);
        $statusChanged = ! $user || $this->status !== $user->status->value;

        if ($roleChanged) {
            Gate::authorize(PermissionName::RolesAssign->value);
        }

        if (($user && $statusChanged) || (! $user && $this->status !== UserStatus::Active->value)) {
            Gate::authorize(PermissionName::UsersSuspend->value);
        }

        $validated = $this->validate($this->rules());

        if ($user) {
            app(UserManagementService::class)->update($user, $validated);

            session()->flash('status', __('Data pengguna berhasil diperbarui.'));
        } else {
            app(UserManagementService::class)->create($validated);

            session()->flash('status', __('Pengguna baru berhasil dibuat.'));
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

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingRoleFilter(): void
    {
        $this->resetPage();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class, 'email')->ignore($this->editingUserId),
            ],
            'role' => ['required', Rule::in(RbacRegistry::roleNames())],
            'status' => ['required', new Enum(UserStatus::class)],
            'password' => $this->editingUserId
                ? ['nullable', 'string', Password::defaults(), 'confirmed']
                : ['required', 'string', Password::defaults(), 'confirmed'],
        ];
    }

    protected function resetForm(): void
    {
        $this->editingUserId = null;
        $this->name = '';
        $this->email = '';
        $this->role = RoleName::Staff->value;
        $this->status = UserStatus::Active->value;
        $this->password = '';
        $this->password_confirmation = '';
        $this->resetErrorBag();
    }
}
