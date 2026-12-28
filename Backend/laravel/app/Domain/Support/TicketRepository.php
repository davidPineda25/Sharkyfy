<?php

namespace App\Domain\Support;

interface TicketRepository
{
    public function nextNumber(): string;

    public function lock(string $number): ?Ticket;

    /** Returns the ticket with its id. */
    public function save(Ticket $ticket): Ticket;

    public function addMessage(int $ticketId, ?int $userId, bool $isStaff, string $body): void;
}
