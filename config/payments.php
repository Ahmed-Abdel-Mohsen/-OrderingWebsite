<?php

return [

    'default_provider' => env('PAYMENT_PROVIDER', 'stripe'),

    'currency' => env('PAYMENT_CURRENCY', 'usd'),

    'abandoned_payment_hours' => (int) env('PAYMENT_ABANDONED_HOURS', 24),

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

];
