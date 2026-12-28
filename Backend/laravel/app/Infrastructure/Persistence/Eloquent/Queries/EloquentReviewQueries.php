<?php

namespace App\Infrastructure\Persistence\Eloquent\Queries;

use App\Application\Review\ReviewQueries;
use App\Application\Shared\Page;
use App\Domain\Order\OrderStatus;
use App\Infrastructure\Persistence\Eloquent\Models\OrderItemModel;
use App\Infrastructure\Persistence\Eloquent\Models\ReviewModel;

final class EloquentReviewQueries implements ReviewQueries
{
    use BuildsPages;

    public function ofProduct(int $productId, int $page, ?int $viewerId = null): Page
    {
        $buyers = OrderItemModel::query()->where('product_id', $productId)
            ->whereHas('order', fn ($q) => $q->whereIn('status', array_column(OrderStatus::sold(), 'value')))
            ->with('order:id,user_id')->get()->pluck('order.user_id')->flip();

        $query = ReviewModel::with('user')->where('product_id', $productId)
            ->where('is_visible', true)->latest('updated_at')->latest('id');

        return $this->page($query, $page, 10, fn (ReviewModel $r) => $this->toArray($r) + [
            'is_verified' => $buyers->has($r->user_id),
            'is_mine' => $r->user_id === $viewerId,
        ]);
    }

    public function all(?bool $isVisible, int $page): Page
    {
        $query = ReviewModel::with(['user', 'product'])
            ->when($isVisible !== null, fn ($q) => $q->where('is_visible', $isVisible))->latest('id');

        return $this->page($query, $page, 20, fn (ReviewModel $r) => $this->toArray($r) + [
            'product_name' => $r->product->name,
            'product_slug' => $r->product->slug,
            'is_visible' => $r->is_visible,
        ]);
    }

    /** @return array<string, mixed> */
    private function toArray(ReviewModel $r): array
    {
        return [
            'id' => $r->id,
            'author' => $r->user->name,
            'rating' => $r->rating,
            'body' => $r->body,
            'created_at' => $r->created_at->toIso8601String(),
        ];
    }
}
