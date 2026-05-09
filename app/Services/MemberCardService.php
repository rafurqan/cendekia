<?php

namespace App\Services;

use App\Models\MemberCard;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class MemberCardService
{
    public function sync(Model $cardable, ?string $cardNumber = null, ?string $cardUid = null, ?string $pin = null): ?MemberCard
    {
        $cardNumber = blank($cardNumber) ? null : trim((string) $cardNumber);
        $cardUid = blank($cardUid) ? null : trim((string) $cardUid);
        $pin = blank($pin) ? null : trim((string) $pin);

        if ($cardNumber === null) {
            if ($cardable->memberCard()->exists()) {
                $this->revokeLinkedApiTokens($cardable);
                $cardable->memberCard()->delete();
            }

            return null;
        }

        $attributes = [
            'card_number' => $cardNumber,
            'card_uid' => $cardUid,
        ];

        if ($pin !== null) {
            $attributes['pin_hash'] = Hash::make($pin);
            $attributes['pin_changed_at'] = now();
        }

        $card = $cardable->memberCard()->updateOrCreate([], $attributes);

        if ($pin !== null) {
            $this->revokeLinkedApiTokens($cardable);
        }

        return $card;
    }

    protected function revokeLinkedApiTokens(Model $cardable): void
    {
        $user = $cardable->getRelationValue('user');

        if (! $user instanceof User && method_exists($cardable, 'user')) {
            $user = $cardable->user()->first();
        }

        if (! $user instanceof User) {
            return;
        }

        $user->tokens()->delete();
        $user->apiRefreshTokens()->whereNull('revoked_at')->update([
            'revoked_at' => now(),
        ]);
    }
}
