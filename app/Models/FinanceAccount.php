<?php

namespace App\Models;

use App\Enums\FinanceAccountType;
use App\Enums\FinanceNormalBalance;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['institution_id', 'code', 'name', 'type', 'normal_balance', 'is_cash', 'opening_balance', 'current_balance', 'is_system', 'is_active', 'sort_order'])]
class FinanceAccount extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'type' => FinanceAccountType::class,
            'normal_balance' => FinanceNormalBalance::class,
            'is_cash' => 'boolean',
            'opening_balance' => 'decimal:2',
            'current_balance' => 'decimal:2',
            'is_system' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeCash(Builder $query): Builder
    {
        return $query->where('is_cash', true);
    }

    /**
     * @return BelongsTo<StaffInstitution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(StaffInstitution::class, 'institution_id');
    }

    /**
     * @return HasMany<FinanceJournalLine, $this>
     */
    public function journalLines(): HasMany
    {
        return $this->hasMany(FinanceJournalLine::class);
    }
}
