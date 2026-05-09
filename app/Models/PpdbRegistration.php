<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'institution_id',
    'ppdb_web_setting_id',
    'academic_year_id',
    'registration_number',
    'invoice_number',
    'invoice_access_token',
    'applicant_name',
    'applicant_email',
    'applicant_phone',
    'status',
    'internal_notes',
    'payment_snapshot',
    'payment_status',
    'preferred_payment_method',
    'payment_amount',
    'minimum_payment_amount',
    'paid_amount',
    'paid_at',
    'reviewed_at',
    'reviewed_by',
    'student_id',
    'converted_at',
    'converted_by',
    'submitted_data',
    'form_schema_snapshot',
    'submitted_at',
])]
#[Hidden(['invoice_access_token'])]
class PpdbRegistration extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'submitted_data' => 'array',
            'form_schema_snapshot' => 'array',
            'payment_snapshot' => 'array',
            'submitted_at' => 'datetime',
            'paid_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'converted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<StaffInstitution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(StaffInstitution::class, 'institution_id');
    }

    /**
     * @return BelongsTo<PpdbWebSetting, $this>
     */
    public function setting(): BelongsTo
    {
        return $this->belongsTo(PpdbWebSetting::class, 'ppdb_web_setting_id');
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function converter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'converted_by');
    }

    /**
     * @return HasMany<PpdbRegistrationPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(PpdbRegistrationPayment::class, 'ppdb_registration_id');
    }

    /**
     * @return HasMany<PpdbRegistrationPayment, $this>
     */
    public function activePayments(): HasMany
    {
        return $this->payments()->active();
    }
}
