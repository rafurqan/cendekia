<?php

namespace App\Models;

use App\Enums\AdministrationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['recipient_name', 'recipient_phone', 'message', 'status', 'scheduled_at', 'sent_at', 'created_by'])]
class WhatsappMessage extends Model
{
    use HasUuids;
    use SoftDeletes;

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'sent_at' => 'datetime', 'status' => AdministrationStatus::class];
    }
}
