<?php

namespace App\Models;

use App\Enums\AdministrationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['institution_id', 'title', 'description', 'target_amount', 'collected_amount', 'start_date', 'end_date', 'status', 'nominal_options'])]
class DonationProgram extends Model
{
    use HasUuids;
    use SoftDeletes;

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return ['target_amount' => 'decimal:2', 'collected_amount' => 'decimal:2', 'start_date' => 'date', 'end_date' => 'date', 'status' => AdministrationStatus::class, 'nominal_options' => 'array'];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(StaffInstitution::class, 'institution_id');
    }
}
