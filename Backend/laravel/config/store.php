<?php

return [
    'currency' => env('STORE_CURRENCY', 'COP'),

    // Amounts in cents.
    'shipping_fee_cents' => (int) env('STORE_SHIPPING_FEE_CENTS', 1200000),
    'free_shipping_from_cents' => (int) env('STORE_FREE_SHIPPING_FROM_CENTS', 25000000),

    // Unpaid orders release their stock after this long.
    'unpaid_order_minutes' => (int) env('STORE_UNPAID_ORDER_MINUTES', 60),

    // The coupon announced at the top of the store. It disappears by itself when it stops working.
    'welcome_coupon' => (string) env('STORE_WELCOME_COUPON', 'WELCOME10'),

    // People stay signed in this long.
    'session_days' => (int) env('STORE_SESSION_DAYS', 30),

    // The code that recovers an account works for this long.
    'recovery_code_minutes' => 10,

    // Filesystem disk for product images.
    'media_disk' => env('MEDIA_DISK', 'public'),

    'payment_gateway' => env('PAYMENT_GATEWAY', 'sandbox'),

    'low_stock_threshold' => 5,

    // Password of the demo accounts. The one in the documentation is only for a local copy.
    'demo_password' => env('STORE_DEMO_PASSWORD', 'sharky123'),

    // Some hosts stop a request as soon as it answers, and erase the files it wrote.
    'defer_mail' => (bool) env('STORE_DEFER_MAIL', true),
    'keeps_uploads' => (bool) env('STORE_KEEPS_UPLOADS', true),

    // Lets the host run the scheduled tasks with a request.
    'cron_secret' => env('CRON_SECRET'),
];
