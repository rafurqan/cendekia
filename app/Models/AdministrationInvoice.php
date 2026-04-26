<?php

namespace App\Models;

use App\Enums\AdministrationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['institution_id', 'student_id', 'invoice_number', 'title', 'description', 'amount', 'paid_amount', 'issued_date', 'due_date', 'status', 'payment_method', 'paid_at', 'notes', 'created_by', 'updated_by'])]
class AdministrationInvoice extends Model
{
    use HasUuids;
    use SoftDeletes;

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'issued_date' => 'date',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'status' => AdministrationStatus::class,
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(StaffInstitution::class, 'institution_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return HasMany<AdministrationInvoicePayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(AdministrationInvoicePayment::class);
    }
}
