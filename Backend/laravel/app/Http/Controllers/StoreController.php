<?php

namespace App\Http\Controllers;

use App\Application\Promotion\WelcomeOffer;
use Illuminate\Http\JsonResponse;

/** What the storefront announces: shipping prices and the welcome coupon. */
class StoreController extends Controller
{
    public function show(WelcomeOffer $offer): JsonResponse
    {
        return $this->data([
            'shipping_fee_cents' => config('store.shipping_fee_cents'),
            'free_shipping_from_cents' => config('store.free_shipping_from_cents'),
            'unpaid_order_minutes' => config('store.unpaid_order_minutes'),
            'welcome_offer' => $offer->handle(config('store.welcome_coupon')),
        ]);
    }
}
