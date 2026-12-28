<?php

namespace App\Infrastructure\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TicketAnsweredMail extends Mailable
{
    use Queueable;

    public function __construct(
        public string $customer,
        public string $number,
        public string $title,
        public string $answer,
        public bool $hasAccount,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->number}: we answered your question");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.ticket-answered', with: [
            'url' => config('app.frontend_url').($this->hasAccount ? "/account/support/{$this->number}" : '/support#contact'),
        ]);
    }
}
