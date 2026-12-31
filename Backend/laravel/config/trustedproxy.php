<?php

return [
    // "*" only where every request arrives through the proxy of the host, as on Vercel. It tells the real address of each visitor.
    'proxies' => env('TRUSTED_PROXIES'),
];
