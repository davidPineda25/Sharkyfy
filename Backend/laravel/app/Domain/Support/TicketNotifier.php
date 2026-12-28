<?php

namespace App\Domain\Support;

interface TicketNotifier
{
    public function answered(Ticket $ticket, string $answer): void;
}
