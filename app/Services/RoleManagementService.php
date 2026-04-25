<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Events\ActivityOccurred;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class RoleManagementService
{
    public function create(array $attributes): Role
    {
        return DB::transaction(function () use ($attributes): Role {
            $role = Role::query()->create([
                'name' => $attributes['name'],
                'guard_name' => 'web',
            ]);

            $role->syncPermissions($attributes['selectedPermissions'] ?? []);

            event(new ActivityOccurred(
                eventName: 'roles.created',
                category: 'access',
                description: 'Role baru dibuat.',
                actor: Auth::user(),
                subject: $role,
                changes: [
                    'name' => $attributes['name'],
                    'permissions' => $attributes['selectedPermissions'] ?? [],
                ],
            ));

            return $role->load('permissions');
        });
    }

    public function update(Role $role, array $attributes): Role
    {
        $this->ensureRoleIsEditable($role);

        return DB::transaction(function () use ($attributes, $role): Role {
            $role->update([
                'name' => $attributes['name'],
            ]);

            $role->syncPermissions($attributes['selectedPermissions'] ?? []);

            event(new ActivityOccurred(
                eventName: 'roles.updated',
                category: 'access',
                description: 'Role diperbarui.',
                actor: Auth::user(),
                subject: $role->fresh(),
                changes: [
                    'name' => $attributes['name'],
                    'permissions' => $attributes['selectedPermissions'] ?? [],
                ],
            ));

            return $role->load('permissions');
        });
    }

    public function isLocked(Role|string $role): bool
    {
        $roleName = $role instanceof Role ? $role->name : $role;

        return in_array($roleName, [
            RoleName::SuperAdmin->value,
            RoleName::Admin->value,
        ], true);
    }

    public function ensureRoleIsEditable(Role $role): void
    {
        if (! $this->isLocked($role)) {
            return;
        }

        throw ValidationException::withMessages([
            'name' => __('Role sistem ini dikelola otomatis dan tidak bisa diubah dari halaman ini.'),
        ]);
    }
}
