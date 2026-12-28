<?php

namespace App\Application\Support;

use App\Application\Shared\Transaction;
use App\Domain\Shared\NotFound;
use App\Domain\Support\TicketRepository;

final readonly class CloseTicket
{
    public function __construct(private TicketRepository $tickets, private Transaction $transaction) {}

    public function handle(string $number): void
    {
        $this->transaction->run(function () use ($number) {
            $ticket = $this->tickets->lock($number) ?? throw new NotFound('Conversation not found.');
            $ticket->close();
            $this->tickets->save($ticket);
        });
    }
}
