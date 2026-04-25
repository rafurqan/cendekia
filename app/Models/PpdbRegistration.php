<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'institution_id',
    'ppdb_web_setting_id',
    'academic_year_id',
    'registration_number',
    'applicant_name',
    'applicant_email',
    'applicant_phone',
    'submitted_data',
    'form_schema_snapshot',
    'submitted_at',
])]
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
            'submitted_at' => 'datetime',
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
}
