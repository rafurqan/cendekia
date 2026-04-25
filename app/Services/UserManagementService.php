<?php

namespace App\Services;

use App\Events\ActivityOccurred;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UserManagementService
{
    public function create(array $attributes): User
    {
        return DB::transaction(function () use ($attributes): User {
            $user = User::query()->create([
                ...Arr::only($attributes, ['name', 'email', 'password', 'status']),
                'must_change_password' => true,
            ]);

            $user->syncRoles([$attributes['role']]);
            app(UserIdentityService::class)->syncForRole($user, $attributes['role']);

            event(new ActivityOccurred(
                eventName: 'users.created',
                category: 'access',
                description: 'Pengguna baru dibuat.',
                actor: Auth::user(),
                subject: $user,
                changes: Arr::only($attributes, ['name', 'email', 'status', 'role']),
            ));

            return $user->load('profileable', 'roles');
        });
    }

    public function update(User $user, array $attributes): User
    {
        return DB::transaction(function () use ($attributes, $user): User {
            $updates = Arr::only($attributes, ['name', 'email', 'status']);

            if (filled($attributes['password'] ?? null)) {
                $updates['password'] = $attributes['password'];
                $updates['must_change_password'] = true;
            }

            $user->update($updates);

            $roleName = $attributes['role'] ?? $user->roles->first()?->name;

            if (isset($attributes['role'])) {
                $user->syncRoles([$attributes['role']]);
            }

            if ($roleName) {
                app(UserIdentityService::class)->syncForRole($user->fresh(), $roleName);
            }

            $freshUser = $user->fresh(['profileable', 'roles']);

            event(new ActivityOccurred(
                eventName: 'users.updated',
                category: 'access',
                description: 'Data pengguna diperbarui.',
                actor: Auth::user(),
                subject: $freshUser,
                changes: [
                    'attributes' => $updates,
                    'role' => $roleName,
                ],
            ));

            return $freshUser;
        });
    }
}
