<?php

namespace App\Models;

use App\Enums\AdministrationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['institution_id', 'visit_date', 'pic_name', 'phone', 'institution_origin', 'purpose', 'guest_count', 'status', 'notes', 'created_by'])]
class GuestBook extends Model
{
    use HasUuids;
    use SoftDeletes;

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return ['visit_date' => 'date', 'guest_count' => 'integer', 'status' => AdministrationStatus::class];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(StaffInstitution::class, 'institution_id');
    }
}
