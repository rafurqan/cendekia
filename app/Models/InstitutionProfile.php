<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'institution_id',
    'short_name',
    'education_stage',
    'tagline',
    'hero_title',
    'hero_description',
    'overview',
    'vision',
    'mission_items',
    'principal_name',
    'principal_title',
    'accreditation',
    'address',
    'phone',
    'email',
    'whatsapp_phone',
    'website_url',
    'maps_url',
    'program_highlights',
    'facility_items',
    'achievement_items',
    'gallery_paths',
    'logo_path',
])]
class InstitutionProfile extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'mission_items' => 'array',
            'program_highlights' => 'array',
            'facility_items' => 'array',
            'achievement_items' => 'array',
            'gallery_paths' => 'array',
        ];
    }

    /**
     * @return BelongsTo<StaffInstitution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(StaffInstitution::class, 'institution_id');
    }
}
