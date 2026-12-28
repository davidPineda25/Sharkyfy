<?php

namespace App\Infrastructure\Mail;

use App\Domain\Support\Ticket;
use App\Domain\Support\TicketNotifier;
use Illuminate\Support\Facades\Mail;

final class MailTicketNotifier implements TicketNotifier
{
    public function answered(Ticket $ticket, string $answer): void
    {
        // The answer is already saved, so a mail server failure must not undo it.
        rescue(fn () => Mail::to($ticket->email)->queue(
            new TicketAnsweredMail($ticket->name, $ticket->number, $ticket->subject, $answer, $ticket->userId !== null),
        ));
    }
}
