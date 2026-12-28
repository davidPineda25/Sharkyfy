<?php

namespace App\Infrastructure\Persistence\Eloquent\Queries;

use App\Application\Dashboard\DashboardQueries;
use App\Domain\Order\OrderStatus;
use App\Domain\Support\TicketStatus;
use App\Infrastructure\Persistence\Eloquent\Models\OrderItemModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductVariantModel;
use App\Infrastructure\Persistence\Eloquent\Models\ReviewModel;
use App\Infrastructure\Persistence\Eloquent\Models\SupportTicketModel;

final class EloquentDashboardQueries implements DashboardQueries
{
    public function summary(int $days): array
    {
        $from = now()->startOfDay()->subDays($days - 1);
        $sold = array_column(OrderStatus::sold(), 'value');

        $byDay = OrderModel::whereIn('status', $sold)->where('placed_at', '>=', $from)
            ->selectRaw('DATE(placed_at) as day, SUM(total_cents) as cents, COUNT(*) as orders')
            ->groupByRaw('DATE(placed_at)')->get()->keyBy('day');

        $sales = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $from->copy()->addDays($i)->toDateString();
            $sales[] = [
                'date' => $day,
                'cents' => (int) ($byDay[$day]->cents ?? 0),
                'orders' => (int) ($byDay[$day]->orders ?? 0),
            ];
        }

        return [
            'sales' => $sales,
            'revenue_cents' => array_sum(array_column($sales, 'cents')),
            'orders' => array_sum(array_column($sales, 'orders')),
            'orders_by_status' => OrderModel::selectRaw('status, COUNT(*) as total')->groupBy('status')
                ->pluck('total', 'status')->map(fn ($n) => (int) $n)->all(),
            'top_products' => OrderItemModel::query()
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('products', 'products.id', '=', 'order_items.product_id')
                ->whereIn('orders.status', $sold)->where('orders.placed_at', '>=', $from)
                ->selectRaw('products.id, products.name, SUM(order_items.quantity) as units')
                ->groupBy('products.id', 'products.name')->orderByDesc('units')->orderBy('products.id')->limit(5)->get()
                ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'units' => (int) $p->units])->all(),
            'low_stock' => ProductVariantModel::with('product')->whereHas('product', fn ($q) => $q->whereNull('deleted_at'))
                ->where('stock', '<=', config('store.low_stock_threshold'))->orderBy('stock')->limit(6)->get()
                ->map(fn (ProductVariantModel $v) => [
                    'variant_id' => $v->id, 'name' => $v->product->name, 'label' => $v->label(), 'stock' => $v->stock,
                ])->all(),
            'open_tickets' => SupportTicketModel::where('status', TicketStatus::Open->value)->count(),
            'latest_reviews' => ReviewModel::with(['user', 'product'])->latest('id')->limit(3)->get()
                ->map(fn (ReviewModel $r) => [
                    'id' => $r->id, 'author' => $r->user->name, 'product' => $r->product->name,
                    'rating' => $r->rating, 'body' => $r->body,
                ])->all(),
        ];
    }
}
