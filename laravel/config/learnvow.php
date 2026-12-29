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

    'features' => [
        'gifts' => (bool) env('FEATURE_GIFTS', true),
        'wishlist_collections' => (bool) env('FEATURE_WISHLIST_COLLECTIONS', true),
        'reviews' => (bool) env('FEATURE_REVIEWS', true),
        'reading_insights' => (bool) env('FEATURE_READING_INSIGHTS', true),
        'referrals' => (bool) env('FEATURE_REFERRALS', true),
        'notifications' => (bool) env('FEATURE_NOTIFICATIONS', true),
        'quote_cards' => (bool) env('FEATURE_QUOTE_CARDS', true),
        'tts_audiobook' => (bool) env('FEATURE_TTS_AUDIOBOOK', true),
        'reading_circles' => (bool) env('FEATURE_READING_CIRCLES', true),
        'coupons_v2' => (bool) env('FEATURE_COUPONS_V2', true),
    ],

    'security' => [
        // Toggle ON after owner and all active Admins enroll TOTP recovery codes.
        'require_admin_2fa' => (bool) env('LEARNVOW_REQUIRE_ADMIN_2FA', false),
    ],

    'referrals' => [
        'reward_days' => (int) env('LEARNVOW_REFERRAL_REWARD_DAYS', 7),
        'monthly_cap' => (int) env('LEARNVOW_REFERRAL_MONTHLY_CAP', 5),
    ],

    'gateway' => [
        'secret' => env('GATEWAY_DEVICE_SECRET'),
        'allowed_senders' => ['bKash', 'NAGAD', 'bkash', 'nagad'],
        'replay_window_seconds' => 300,
    ],

    'android' => [
        'min_android_version' => (string) env('ANDROID_MIN_VERSION', '1.0.0'),
        'latest_android_version' => (string) env('ANDROID_LATEST_VERSION', '1.0.0'),
        'update_url' => (string) env('ANDROID_UPDATE_URL', 'https://vynixcore.top/'),
        'maintenance_mode' => (bool) env('ANDROID_MAINTENANCE_MODE', false),
        'maintenance_message_en' => (string) env(
            'ANDROID_MAINTENANCE_MESSAGE_EN',
            'LearnVow is undergoing scheduled maintenance. Please try again shortly.'
        ),
        'maintenance_message_bn' => (string) env(
            'ANDROID_MAINTENANCE_MESSAGE_BN',
            'লার্নভাউে নির্ধারিত রক্ষণাবেক্ষণ চলছে। অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।'
        ),
    ],
];
