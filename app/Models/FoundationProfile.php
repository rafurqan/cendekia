<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'key',
    'name',
    'short_name',
    'established_year',
    'tagline',
    'hero_title',
    'hero_description',
    'about',
    'vision',
    'mission_items',
    'chairperson_name',
    'chairperson_title',
    'address',
    'phone',
    'email',
    'whatsapp_phone',
    'website_url',
    'office_hours',
    'maps_url',
    'instagram_url',
    'facebook_url',
    'youtube_url',
    'logo_path',
])]
class FoundationProfile extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'mission_items' => 'array',
        ];
    }
}
