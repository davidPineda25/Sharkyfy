<?php

namespace App\Domain\User;

enum Permission: string
{
    case ViewPanel = 'panel.view';
    case ManageCatalog = 'catalog.manage';
    case ManageStock = 'stock.manage';
    case ViewOrders = 'orders.view';
    case ManageOrders = 'orders.manage';
    case ViewPayments = 'payments.view';
    case RefundPayments = 'payments.refund';
    case ManageUsers = 'users.manage';
    case ManageSupport = 'support.manage';
    case ManageCoupons = 'coupons.manage';
    case ModerateReviews = 'reviews.moderate';
}
