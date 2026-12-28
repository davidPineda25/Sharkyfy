<?php

namespace App\Infrastructure\Persistence\Eloquent\Queries;

use App\Application\Payment\PaymentQueries;
use App\Application\Shared\Page;
use App\Infrastructure\Persistence\Eloquent\Models\PaymentModel;

final class EloquentPaymentQueries implements PaymentQueries
{
    use BuildsPages;

    public function all(?string $search, ?string $status, int $page): Page
    {
        $query = PaymentModel::with('order.user')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search, fn ($q) => $this->contains($q, ['reference'], $search))
            ->latest('id');

        return $this->page($query, $page, 20, fn (PaymentModel $p) => [
            'id' => $p->id,
            'reference' => $p->reference,
            'provider' => $p->provider,
            'method' => $p->method,
            'status' => $p->status,
            'amount_cents' => $p->amount_cents,
            'failure_reason' => $p->failure_reason,
            'order_number' => $p->order->number,
            'customer' => $p->order->user->name,
            'created_at' => $p->created_at->toIso8601String(),
        ]);
    }
}
