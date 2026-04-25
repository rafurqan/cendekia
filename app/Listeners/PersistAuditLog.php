<?php

namespace App\Listeners;

use App\Events\ActivityOccurred;
use App\Services\AuditLogger;

class PersistAuditLog
{
    public function __construct(
        protected AuditLogger $auditLogger,
    ) {}

    public function handle(ActivityOccurred $event): void
    {
        $this->auditLogger->record(
            eventName: $event->eventName,
            category: $event->category,
            description: $event->description,
            actor: $event->actor,
            subject: $event->subject,
            changes: $event->changes,
            context: $event->context,
        );
    }
}
