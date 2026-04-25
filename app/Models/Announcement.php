<?php

namespace App\Models;

use App\Enums\AdministrationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['institution_id', 'template_id', 'title', 'body', 'status', 'priority', 'recipient_type', 'published_at', 'created_by', 'updated_by'])]
class Announcement extends Model
{
    use HasUuids;
    use SoftDeletes;

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'status' => AdministrationStatus::class];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(StaffInstitution::class, 'institution_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(AnnouncementTemplate::class, 'template_id');
    }
}
