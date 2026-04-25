<?php

namespace App\Services;

use App\Enums\UserIdentityType;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class UserIdentityService
{
    public function syncForRole(User $user, string $roleName): void
    {
        $identityType = UserIdentityType::fromRole($roleName);
        $currentProfile = $user->profileable;
        $expectedModelClass = $identityType->modelClass();

        if ($currentProfile instanceof $expectedModelClass) {
            $currentProfile->fill($this->attributesFor($user, $identityType))->save();

            return;
        }

        if ($currentProfile instanceof Model && method_exists($currentProfile, 'delete')) {
            $currentProfile->delete();
        }

        /** @var Model $profile */
        $profile = $expectedModelClass::query()->create(
            $this->attributesFor($user, $identityType)
        );

        $user->profileable()->associate($profile);
        $user->save();
    }

    /**
     * @return array<string, mixed>
     */
    protected function attributesFor(User $user, UserIdentityType $identityType): array
    {
        $attributes = [
            'full_name' => $user->name,
            'email' => $user->email,
            'status' => $user->status->value,
        ];

        return match ($identityType) {
            UserIdentityType::Staff => $attributes,
            UserIdentityType::Teacher => [
                ...$attributes,
                'employee_type' => 'permanent',
            ],
            UserIdentityType::Student => $attributes,
            UserIdentityType::Parent => [
                ...$attributes,
                'relation' => 'guardian',
            ],
        };
    }
}
