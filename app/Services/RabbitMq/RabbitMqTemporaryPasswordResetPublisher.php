<?php

namespace App\Services\RabbitMq;

use App\Contracts\PublishesTemporaryPasswordResetMessages;
use App\Models\User;

class RabbitMqTemporaryPasswordResetPublisher implements PublishesTemporaryPasswordResetMessages
{
    public function publish(User $user, string $temporaryPassword): void
    {
        app(RabbitMqEmailBus::class)->publish([
            'type' => 'auth.temporary_password_reset',
            'user_id' => $user->id,
            'email' => $user->email,
            'display_name' => $user->displayName(),
            'temporary_password' => $temporaryPassword,
            'published_at' => now()->toIso8601String(),
        ]);
    }
}
