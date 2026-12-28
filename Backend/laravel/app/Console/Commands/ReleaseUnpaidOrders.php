<?php

namespace App\Console\Commands;

use App\Application\Order\CancelOrder;
use App\Domain\Order\OrderRepository;
use App\Domain\Shared\RuleViolation;
use Illuminate\Console\Command;

class ReleaseUnpaidOrders extends Command
{
    protected $signature = 'orders:release-unpaid';

    protected $description = 'Cancel orders that were never paid and return their units to stock';

    public function handle(OrderRepository $orders, CancelOrder $cancel): int
    {
        $limit = new \DateTimeImmutable('-'.config('store.unpaid_order_minutes').' minutes');
        $released = 0;

        foreach ($orders->unpaidSince($limit) as $number) {
            try {
                $cancel->handle($number, null);
                $released++;
            } catch (RuleViolation) {
                // Paid in the meantime, or a payment is still in progress.
            }
        }

        $this->info("Released {$released} unpaid orders.");

        return self::SUCCESS;
    }
}
