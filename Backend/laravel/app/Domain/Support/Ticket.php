<?php

namespace App\Domain\Support;

use App\Domain\Shared\RuleViolation;

final class Ticket
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $number,
        public readonly ?int $userId,
        public readonly ?int $orderId,
        public readonly string $name,
        public readonly string $email,
        public readonly TicketTopic $topic,
        public readonly string $subject,
        private TicketStatus $status = TicketStatus::Open,
    ) {}

    public function status(): TicketStatus
    {
        return $this->status;
    }

    /** A customer's message puts the ticket back in the queue; an answer takes it out. */
    public function addMessage(bool $fromStaff): void
    {
        if ($this->status === TicketStatus::Closed) {
            throw new RuleViolation('This conversation is closed. Open a new one and we will help you.');
        }
        $this->status = $fromStaff ? TicketStatus::Answered : TicketStatus::Open;
    }

    public function close(): void
    {
        $this->status = TicketStatus::Closed;
    }
}
