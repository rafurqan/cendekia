<?php

namespace App\Services;

use App\Models\MemberCard;
use Illuminate\Database\Eloquent\Model;

class MemberCardService
{
    public function sync(Model $cardable, ?string $cardNumber = null, ?string $cardUid = null): ?MemberCard
    {
        $cardNumber = blank($cardNumber) ? null : trim((string) $cardNumber);
        $cardUid = blank($cardUid) ? null : trim((string) $cardUid);

        if ($cardNumber === null) {
            $cardable->memberCard()?->delete();

            return null;
        }

        return $cardable->memberCard()->updateOrCreate(
            [],
            [
                'card_number' => $cardNumber,
                'card_uid' => $cardUid,
            ],
        );
    }
}
