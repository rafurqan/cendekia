<?php

namespace App\Services\RabbitMq;

use App\Mail\TemporaryPasswordResetMail;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

class RabbitMqEmailMessageHandler
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(array $payload): void
    {
        $type = $payload['type'] ?? null;

        if ($type !== 'auth.temporary_password_reset') {
            throw new InvalidArgumentException('Tipe pesan email RabbitMQ tidak dikenali.');
        }

        $email = $payload['email'] ?? null;
        $displayName = $payload['display_name'] ?? null;
        $temporaryPassword = $payload['temporary_password'] ?? null;

        if (! is_string($email) || ! is_string($displayName) || ! is_string($temporaryPassword)) {
            throw new InvalidArgumentException('Payload email RabbitMQ tidak lengkap.');
        }

        Mail::to($email)->send(new TemporaryPasswordResetMail(
            displayName: $displayName,
            temporaryPassword: $temporaryPassword,
        ));
    }
}
