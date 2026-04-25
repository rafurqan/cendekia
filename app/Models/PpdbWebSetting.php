<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'institution_id',
    'academic_year_id',
    'site_title',
    'school_phone',
    'school_address',
    'school_email',
    'registration_contact_name',
    'registration_contact_phone',
    'ppdb_status',
    'sort_order',
    'website_url',
    'logo_path',
    'homepage_use_template',
    'homepage_steps',
    'schedule_items',
    'custom_statuses',
    'standard_form_sections',
    'custom_form_sections',
    'special_programs',
    'requirement_sections',
    'information_sections',
    're_registration_steps',
])]
class PpdbWebSetting extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'homepage_use_template' => 'boolean',
            'homepage_steps' => 'array',
            'schedule_items' => 'array',
            'custom_statuses' => 'array',
            'standard_form_sections' => 'array',
            'custom_form_sections' => 'array',
            'special_programs' => 'array',
            'requirement_sections' => 'array',
            'information_sections' => 'array',
            're_registration_steps' => 'array',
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
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
