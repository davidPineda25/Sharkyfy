<?php

namespace App\Infrastructure\Persistence\Eloquent\Queries;

use App\Application\Shared\Page;
use App\Application\Support\TicketQueries;
use App\Infrastructure\Persistence\Eloquent\Models\SupportMessageModel;
use App\Infrastructure\Persistence\Eloquent\Models\SupportTicketModel;

final class EloquentTicketQueries implements TicketQueries
{
    use BuildsPages;

    public function ofCustomer(int $userId, int $page): Page
    {
        $query = SupportTicketModel::where('user_id', $userId)->latest('updated_at')->latest('id');

        return $this->page($query, $page, 10, $this->summary(...));
    }

    public function detail(string $number, ?int $ownerId = null): ?array
    {
        $ticket = SupportTicketModel::with(['order', 'messages.user'])->where('number', $number)
            ->when($ownerId !== null, fn ($q) => $q->where('user_id', $ownerId))->first();

        return $ticket === null ? null : $this->summary($ticket) + [
            'order_number' => $ticket->order?->number,
            'messages' => $ticket->messages->map(fn (SupportMessageModel $m) => [
                'id' => $m->id,
                'is_staff' => $m->is_staff,
                // Shoppers talk to the store, not to a named employee.
                'author' => $m->is_staff && $ownerId !== null ? 'Sharkyfy support' : ($m->user?->name ?? $ticket->name),
                'body' => $m->body,
                'created_at' => $m->created_at->toIso8601String(),
            ])->all(),
        ];
    }

    public function all(?string $search, ?string $status, int $page): Page
    {
        $query = SupportTicketModel::query()
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search, fn ($q) => $this->contains($q, ['number', 'name', 'email', 'subject'], $search))
            ->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'answered' THEN 1 ELSE 2 END")
            ->latest('updated_at')->latest('id');

        return $this->page($query, $page, 20, $this->summary(...));
    }

    /** @return array<string, mixed> */
    private function summary(SupportTicketModel $t): array
    {
        return $t->only(['number', 'name', 'email', 'topic', 'subject', 'status']) + [
            'created_at' => $t->created_at->toIso8601String(),
            'updated_at' => $t->updated_at->toIso8601String(),
        ];
    }
}
