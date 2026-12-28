<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Support\Ticket;
use App\Domain\Support\TicketRepository;
use App\Domain\Support\TicketStatus;
use App\Domain\Support\TicketTopic;
use App\Infrastructure\Persistence\Eloquent\Models\SupportMessageModel;
use App\Infrastructure\Persistence\Eloquent\Models\SupportTicketModel;

final class EloquentTicketRepository implements TicketRepository
{
    public function nextNumber(): string
    {
        do {
            $number = 'HELP-'.random_int(100000, 999999);
        } while (SupportTicketModel::where('number', $number)->exists());

        return $number;
    }

    public function lock(string $number): ?Ticket
    {
        $model = SupportTicketModel::where('number', $number)->lockForUpdate()->first();

        return $model ? $this->toDomain($model) : null;
    }

    public function save(Ticket $ticket): Ticket
    {
        $model = SupportTicketModel::updateOrCreate(['id' => $ticket->id], [
            'number' => $ticket->number,
            'user_id' => $ticket->userId,
            'order_id' => $ticket->orderId,
            'name' => $ticket->name,
            'email' => $ticket->email,
            'topic' => $ticket->topic->value,
            'subject' => $ticket->subject,
            'status' => $ticket->status()->value,
        ]);
        // A second message with the same status still moves the conversation to the top.
        $model->touch();

        return $this->toDomain($model);
    }

    public function addMessage(int $ticketId, ?int $userId, bool $isStaff, string $body): void
    {
        SupportMessageModel::create([
            'support_ticket_id' => $ticketId, 'user_id' => $userId, 'is_staff' => $isStaff, 'body' => $body,
        ]);
    }

    private function toDomain(SupportTicketModel $m): Ticket
    {
        return new Ticket(
            $m->id, $m->number, $m->user_id, $m->order_id, $m->name, $m->email,
            TicketTopic::from($m->topic), $m->subject, TicketStatus::from($m->status),
        );
    }
}
