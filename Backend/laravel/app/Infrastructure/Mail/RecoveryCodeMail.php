<?php

namespace App\Infrastructure\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RecoveryCodeMail extends Mailable
{
    use Queueable;

    public function __construct(public string $customer, public string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->code} is your Sharkyfy code");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.recovery-code', with: ['minutes' => config('store.recovery_code_minutes')]);
    }
}
