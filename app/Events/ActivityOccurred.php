<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ActivityOccurred implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  array<string, mixed>  $changes
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        public readonly string $eventName,
        public readonly string $category,
        public readonly string $description,
        public readonly ?User $actor = null,
        public readonly Model|string|null $subject = null,
        public readonly array $changes = [],
        public readonly array $context = [],
    ) {}
}
