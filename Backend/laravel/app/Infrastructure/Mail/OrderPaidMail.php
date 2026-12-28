<?php

namespace App\Infrastructure\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OrderPaidMail extends Mailable
{
    use Queueable;

    /** @param list<array{name: string, quantity: int, total: string}> $lines */
    public function __construct(
        public string $customer,
        public string $number,
        public array $lines,
        public ?string $discount,
        public string $shipping,
        public string $total,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "We received your order {$this->number}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.order-paid', with: [
            'url' => config('app.frontend_url')."/account/orders/{$this->number}",
        ]);
    }
}
