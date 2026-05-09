<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MobileAccountProvisioningService
{
    public function sync(Model $profile, RoleName $role, bool $createIfMissing = false): ?User
    {
        $user = $profile->getRelationValue('user');

        if (! $user instanceof User && $createIfMissing) {
            $user = User::query()->create([
                'name' => $this->profileName($profile),
                'email' => $this->emailFor($profile, $role),
                'password' => Str::password(48),
                'status' => $this->profileStatus($profile),
                'must_change_password' => false,
            ]);
            $user->profileable()->associate($profile);
            $user->save();
        }

        if (! $user instanceof User) {
            return null;
        }

        $updates = [
            'name' => $this->profileName($profile),
            'status' => $this->profileStatus($profile),
        ];

        $profileEmail = trim((string) data_get($profile, 'email', ''));

        if ($profileEmail !== '' && ! $this->emailIsUsedByAnotherUser($profileEmail, $user)) {
            $updates['email'] = $profileEmail;
        }

        $user->update($updates);

        if (! $user->hasRole($role->value)) {
            $user->assignRole($role->value);
        }

        return $user->fresh(['roles', 'permissions']);
    }

    protected function profileName(Model $profile): string
    {
        $name = trim((string) data_get($profile, 'full_name', ''));

        return $name !== '' ? $name : 'Pengguna Mobile';
    }

    protected function profileStatus(Model $profile): UserStatus
    {
        $status = UserStatus::tryFrom((string) data_get($profile, 'status', UserStatus::Active->value));

        return $status ?? UserStatus::Inactive;
    }

    protected function emailFor(Model $profile, RoleName $role): string
    {
        $profileEmail = trim((string) data_get($profile, 'email', ''));

        if ($profileEmail !== '' && ! User::query()->where('email', $profileEmail)->exists()) {
            return $profileEmail;
        }

        return sprintf('mobile+%s.%s@cendekia.local', $role->value, $profile->getKey());
    }

    protected function emailIsUsedByAnotherUser(string $email, User $user): bool
    {
        return User::query()
            ->where('email', $email)
            ->whereKeyNot($user->getKey())
            ->exists();
    }
}
