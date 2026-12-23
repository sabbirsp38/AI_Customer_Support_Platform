<?php

/*
|--------------------------------------------------------------------------
| Plans (FND-1, BIL-1)
|--------------------------------------------------------------------------
| Plans, prices and limits are defined here and seeded into the plans table.
| Support-platform limits cover messages, bots and storage (BIL-1).
*/

return [
    'default' => 'free',

    'currency' => env('CASHIER_CURRENCY', 'usd'),

    'plans' => [
        'free' => [
            'name' => 'Free',
            'description' => 'For a first support bot and a small knowledge base.',
            'sort_order' => 1,
            'prices' => ['monthly' => 0, 'yearly' => 0],
            'stripe_price_ids' => ['monthly' => null, 'yearly' => null],
            'limits' => [
                'seats' => 2,
                'projects' => 3,
                'api_keys' => 1,
                'bots' => 1,
                'messages' => 200,
                'storage_bytes' => 50_000_000,
            ],
            'features' => ['projects', 'bots', 'widget'],
        ],
        'pro' => [
            'name' => 'Pro',
            'description' => 'For growing teams with more conversations and knowledge.',
            'sort_order' => 2,
            'prices' => ['monthly' => 2900, 'yearly' => 29000],
            'stripe_price_ids' => [
                'monthly' => env('STRIPE_PRICE_PRO_MONTHLY'),
                'yearly' => env('STRIPE_PRICE_PRO_YEARLY'),
            ],
            'limits' => [
                'seats' => 10,
                'projects' => 50,
                'api_keys' => 10,
                'bots' => 5,
                'messages' => 5000,
                'storage_bytes' => 500_000_000,
            ],
            'features' => ['projects', 'api_keys', 'priority_support', 'bots', 'widget', 'analytics'],
        ],
        'business' => [
            'name' => 'Business',
            'description' => 'For organizations with higher volume and advanced needs.',
            'sort_order' => 3,
            'prices' => ['monthly' => 9900, 'yearly' => 99000],
            'stripe_price_ids' => [
                'monthly' => env('STRIPE_PRICE_BUSINESS_MONTHLY'),
                'yearly' => env('STRIPE_PRICE_BUSINESS_YEARLY'),
            ],
            'limits' => [
                'seats' => null,
                'projects' => null,
                'api_keys' => null,
                'bots' => null,
                'messages' => null,
                'storage_bytes' => null,
            ],
            'features' => ['projects', 'api_keys', 'priority_support', 'audit_log', 'advanced_security', 'bots', 'widget', 'analytics'],
        ],
    ],
];
