<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Payment\Payment;
use App\Domain\Payment\PaymentMethod;
use App\Domain\Payment\PaymentRepository;
use App\Domain\Payment\PaymentStatus;
use App\Domain\Shared\Money;
use App\Infrastructure\Persistence\Eloquent\Models\PaymentModel;

final class EloquentPaymentRepository implements PaymentRepository
{
    public function save(Payment $payment): Payment
    {
        return $this->toDomain(PaymentModel::updateOrCreate(['id' => $payment->id], [
            'order_id' => $payment->orderId,
            'provider' => $payment->provider,
            'reference' => $payment->reference,
            'method' => $payment->method->value,
            'status' => $payment->status()->value,
            'amount_cents' => $payment->amount->cents,
            'currency' => $payment->amount->currency,
            'failure_reason' => $payment->failureReason(),
            'paid_at' => $payment->paidAt(),
        ]));
    }

    public function lock(int $id): ?Payment
    {
        $model = PaymentModel::lockForUpdate()->find($id);

        return $model ? $this->toDomain($model) : null;
    }

    public function lockApprovedOf(int $orderId): ?Payment
    {
        $model = PaymentModel::where('order_id', $orderId)
            ->where('status', PaymentStatus::Approved->value)->lockForUpdate()->first();

        return $model ? $this->toDomain($model) : null;
    }

    public function hasPendingSince(int $orderId, \DateTimeImmutable $since): bool
    {
        return PaymentModel::where('order_id', $orderId)
            ->where('status', PaymentStatus::Pending->value)
            ->where('created_at', '>=', $since)->exists();
    }

    private function toDomain(PaymentModel $m): Payment
    {
        return new Payment(
            $m->id, $m->order_id, $m->provider, $m->reference, PaymentMethod::from($m->method),
            new Money($m->amount_cents, $m->currency), PaymentStatus::from($m->status),
            $m->failure_reason, $m->paid_at?->toDateTimeImmutable(),
        );
    }
}
