<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'institution_id',
    'ppdb_web_setting_id',
    'page_key',
    'visitor_key',
    'ip_address',
    'user_agent',
    'visited_at',
])]
class PpdbPageVisit extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'visited_at' => 'datetime',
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
}
