<?php

return [
    'enabled' => (bool) env('BOT_ENABLED', true),

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        // Ordered 6-model free-tier failover chain (verified live against Gemini API; sub-2s Bangla + tool calling).
        'models' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env(
                'GEMINI_MODELS',
                'gemini-3.5-flash-lite,gemini-3.1-flash-lite,gemini-flash-lite-latest,gemini-3.1-flash-lite-preview,gemini-3-flash-preview,gemini-3.8-flash'
            ))
        ))),
        'timeout_seconds' => (int) env('GEMINI_TIMEOUT_SECONDS', 15),
        'cooldown_seconds' => (int) env('GEMINI_COOLDOWN_SECONDS', 60),
        'max_tool_hops' => (int) env('GEMINI_MAX_TOOL_HOPS', 5),
        'temperature' => (float) env('GEMINI_TEMPERATURE', 0.35),
        'max_output_tokens' => (int) env('GEMINI_MAX_OUTPUT_TOKENS', 900),
    ],

    'meta' => [
        'graph_version' => env('META_GRAPH_VERSION', 'v22.0'),
        'app_id' => env('META_APP_ID', '1159185553667258'),
        'app_secret' => env('META_APP_SECRET'),
        'verify_token' => env('META_WEBHOOK_VERIFY_TOKEN'),
        'page_id' => env('META_PAGE_ID', '734990249697122'),
        'page_access_token' => env('META_PAGE_ACCESS_TOKEN'),
        // Meta Business Suite Page Inbox app ID used for Conversation Routing / Handover Protocol.
        'page_inbox_app_id' => env('META_PAGE_INBOX_APP_ID', '263902037430900'),
        'require_signature' => (bool) env('META_REQUIRE_SIGNATURE', true),
    ],

    'whatsapp' => [
        'enabled' => (bool) env('WHATSAPP_BOT_ENABLED', false),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'verify_token' => env('WHATSAPP_WEBHOOK_VERIFY_TOKEN', env('META_WEBHOOK_VERIFY_TOKEN')),
    ],

    'support' => [
        'hours_en' => env('BOT_SUPPORT_HOURS_EN', '10:00 AM – 10:00 PM (BST, Bangladesh Time)'),
        'hours_bn' => env('BOT_SUPPORT_HOURS_BN', 'সকাল ১০টা – রাত ১০টা (বাংলাদেশ সময়)'),
        'email' => env('BOT_SUPPORT_EMAIL', 'support@vynixcore.top'),
        'phone' => env('BOT_SUPPORT_PHONE', '+880 1700-000000'),
    ],

    'limits' => [
        'max_history_messages' => (int) env('BOT_MAX_HISTORY_MESSAGES', 14),
        'per_user_per_minute' => (int) env('BOT_RATE_LIMIT_PER_MINUTE', 20),
        'messaging_window_hours' => 24,
    ],
];
