<?php

namespace App\Models\Concerns;

use App\Models\MemberCard;
use Illuminate\Database\Eloquent\Relations\MorphOne;

trait HasMemberCard
{
    /**
     * @return MorphOne<MemberCard, $this>
     */
    public function memberCard(): MorphOne
    {
        return $this->morphOne(MemberCard::class, 'cardable');
    }
}
