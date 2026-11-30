<?php

return [
    'supported_locales' => ['en', 'bn'],
    'default_locale' => 'en',
    'locale_cookie' => 'learnvow_locale',

    'roles' => [
        'guest',
        'reader',
        'author',
        'admin',
        'super-admin',
        'support',
        'print-partner',
    ],

    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'LearnVow Owner'),
        'email' => env('SUPER_ADMIN_EMAIL', 'owner@learnvow.com'),
        'phone' => env('SUPER_ADMIN_PHONE', '+8801700000000'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
    ],

    'money' => [
        'currency' => 'BDT',
        'symbol' => '৳',
        'author_share_pct' => 80,
        'premium_monthly_poisha' => 9900,
        'trial_days' => 7,
        'grace_days' => 3,
        'min_payout_poisha' => 50000,
        'wallet_topup_presets_poisha' => [5000, 10000, 20000, 50000], // ৳50, ৳100, ৳200, ৳500
    ],

    'payments' => [
        'default_driver' => env('LEARNVOW_PAYMENT_DRIVER', 'manual'),
        // Payment processing fee in basis points (100 bps = 1.00%), pure integer math.
        'fee_bps' => [
            'manual' => (int) env('LEARNVOW_MANUAL_FEE_BPS', 0),
            'wallet' => 0,
            'sslcommerz' => (int) env('LEARNVOW_SSLCOMMERZ_FEE_BPS', 250),
        ],
        'manual_accounts' => [
            'bkash' => [
                'label' => 'bKash Send Money (Personal)',
                'label_bn' => 'বিকাশ সেন্ড মানি (পার্সোনাল)',
                'number' => env('LEARNVOW_BKASH_NUMBER', '01700-000000'),
            ],
            'nagad' => [
                'label' => 'Nagad Send Money (Personal)',
                'label_bn' => 'নগদ সেন্ড মানি (পার্সোনাল)',
                'number' => env('LEARNVOW_NAGAD_NUMBER', '01700-000000'),
            ],
        ],
        'sslcommerz' => [
            'enabled' => false,
            'webhook_secret' => env('SSLCOMMERZ_WEBHOOK_SECRET', 'learnvow-sslcommerz-stub-secret'),
        ],
    ],
];
