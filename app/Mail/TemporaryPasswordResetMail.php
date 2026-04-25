<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TemporaryPasswordResetMail extends Mailable
{
    use Queueable;

    public function __construct(
        public readonly string $displayName,
        public readonly string $temporaryPassword,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Password sementara akun Cendekia',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.auth.temporary-password-reset',
        );
    }
}
