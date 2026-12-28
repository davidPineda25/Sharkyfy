<?php

namespace App\Application\Support;

use App\Application\Shared\Transaction;
use App\Domain\Shared\NotFound;
use App\Domain\Support\Ticket;
use App\Domain\Support\TicketNotifier;
use App\Domain\Support\TicketRepository;

final readonly class ReplyToTicket
{
    public function __construct(
        private TicketRepository $tickets,
        private TicketNotifier $notifier,
        private Transaction $transaction,
    ) {}

    public function asCustomer(string $number, int $userId, string $body): void
    {
        $this->reply($number, $userId, $body, false);
    }

    public function asStaff(string $number, int $userId, string $body): void
    {
        $ticket = $this->reply($number, $userId, $body, true);
        $this->notifier->answered($ticket, $body);
    }

    private function reply(string $number, int $userId, string $body, bool $isStaff): Ticket
    {
        return $this->transaction->run(function () use ($number, $userId, $body, $isStaff) {
            $ticket = $this->tickets->lock($number);
            if ($ticket === null || (! $isStaff && $ticket->userId !== $userId)) {
                throw new NotFound('Conversation not found.');
            }
            $ticket->addMessage($isStaff);
            $this->tickets->addMessage($ticket->id, $userId, $isStaff, $body);

            return $this->tickets->save($ticket);
        });
    }
}
