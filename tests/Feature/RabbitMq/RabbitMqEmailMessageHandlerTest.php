<?php

namespace Tests\Feature\RabbitMq;

use App\Mail\TemporaryPasswordResetMail;
use App\Services\RabbitMq\RabbitMqEmailMessageHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Tests\TestCase;

class RabbitMqEmailMessageHandlerTest extends TestCase
{
    use RefreshDatabase;

    public function test_handler_sends_temporary_password_email(): void
    {
        Mail::fake();

        app(RabbitMqEmailMessageHandler::class)->handle([
            'type' => 'auth.temporary_password_reset',
            'email' => 'user@example.com',
            'display_name' => 'User Cendekia',
            'temporary_password' => 'Abc12345!',
        ]);

        Mail::assertSent(TemporaryPasswordResetMail::class, function (TemporaryPasswordResetMail $mail): bool {
            return $mail->hasTo('user@example.com')
                && $mail->displayName === 'User Cendekia'
                && $mail->temporaryPassword === 'Abc12345!';
        });
    }

    public function test_handler_rejects_unknown_message_type(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(RabbitMqEmailMessageHandler::class)->handle([
            'type' => 'auth.unknown_message',
        ]);
    }
}
