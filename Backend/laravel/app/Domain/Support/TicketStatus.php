<?php

namespace App\Domain\Support;

enum TicketStatus: string
{
    /** Waiting for the store. */
    case Open = 'open';
    /** Waiting for the customer. */
    case Answered = 'answered';
    case Closed = 'closed';
}
