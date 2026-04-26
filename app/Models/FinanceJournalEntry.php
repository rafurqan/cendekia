<?php

namespace App\Models;

use App\Enums\FinanceJournalStatus;
use App\Enums\FinanceTransactionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['institution_id', 'entry_number', 'entry_date', 'type', 'status', 'amount', 'payment_method', 'source_type', 'source_id', 'source_action', 'description', 'notes', 'created_by', 'voided_at', 'void_reason', 'voided_by'])]
class FinanceJournalEntry extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'type' => FinanceTransactionType::class,
            'status' => FinanceJournalStatus::class,
            'amount' => 'decimal:2',
            'voided_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePosted(Builder $query): Builder
    {
        return $query->where('status', FinanceJournalStatus::Posted->value);
    }

    /**
     * @return BelongsTo<StaffInstitution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(StaffInstitution::class, 'institution_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<FinanceJournalLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(FinanceJournalLine::class);
    }
}
