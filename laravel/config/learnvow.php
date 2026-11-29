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
        'min_payout_poisha' => 50000,
    ],
];
