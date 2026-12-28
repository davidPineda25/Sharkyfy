<?php

namespace App\Application\Support;

use App\Application\Shared\Transaction;
use App\Domain\Order\OrderRepository;
use App\Domain\Shared\RuleViolation;
use App\Domain\Support\Ticket;
use App\Domain\Support\TicketRepository;
use App\Domain\Support\TicketTopic;

final readonly class OpenTicket
{
    public function __construct(
        private TicketRepository $tickets,
        private OrderRepository $orders,
        private Transaction $transaction,
    ) {}

    /** @param array{name: string, email: string, topic: string, subject: string, message: string, order_number?: string|null} $data */
    public function handle(?int $userId, array $data): Ticket
    {
        return $this->transaction->run(function () use ($userId, $data) {
            $orderId = null;
            if (! empty($data['order_number'])) {
                $orderId = $this->orders->idFor($data['order_number'], $data['email'])
                    ?? throw new RuleViolation('We could not find that order with this email. Check both, or leave the order empty.');
            }

            $ticket = $this->tickets->save(new Ticket(
                null, $this->tickets->nextNumber(), $userId, $orderId, $data['name'], $data['email'],
                TicketTopic::from($data['topic']), $data['subject'],
            ));
            $this->tickets->addMessage($ticket->id, $userId, false, $data['message']);

            return $ticket;
        });
    }
}
