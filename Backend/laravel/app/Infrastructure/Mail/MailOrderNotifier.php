<?php

namespace App\Infrastructure\Mail;

use App\Domain\Order\Order;
use App\Domain\Order\OrderNotifier;
use App\Domain\User\UserRepository;
use Illuminate\Support\Facades\Mail;

final readonly class MailOrderNotifier implements OrderNotifier
{
    public function __construct(private UserRepository $users) {}

    public function orderPaid(Order $order): void
    {
        $user = $this->users->find($order->userId);

        // A mail server failure must not turn a paid order into an error.
        rescue(fn () => Mail::to($user->email)->queue(new OrderPaidMail(
            customer: $user->name,
            number: $order->number,
            lines: array_map(fn ($item) => [
                'name' => trim($item->productName.' '.($item->variantLabel ? "({$item->variantLabel})" : '')),
                'quantity' => $item->quantity,
                'total' => self::format($item->total()->cents),
            ], $order->items),
            discount: $order->discount?->cents ? self::format($order->discount->cents) : null,
            shipping: self::format($order->shipping->cents),
            total: self::format($order->total()->cents),
        )));
    }

    private static function format(int $cents): string
    {
        return '$'.number_format($cents / 100, 0, ',', '.');
    }
}
