<?php

return [
    'enabled' => (bool) env('BOT_ENABLED', true),

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        // Comma-separated pool of authorized Gemini API keys (primary + backups). Automatically merged with GEMINI_API_KEY.
        'api_keys' => array_values(array_unique(array_filter(array_map(
            'trim',
            explode(',', (string) env('GEMINI_API_KEYS', '').','.((string) env('GEMINI_API_KEY', '')))
        )))),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        // Ordered 6-model free-tier failover chain (verified live against Gemini API; sub-2s Bangla + audio + vision + tool calling).
        'models' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env(
                'GEMINI_MODELS',
                'gemini-3.5-flash-lite,gemini-3.1-flash-lite,gemini-flash-lite-latest,gemini-3.1-flash-lite-preview,gemini-3-flash-preview,gemini-3.8-flash'
            ))
        ))),
        'text_models' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env(
                'GEMINI_TEXT_MODELS',
                'gemini-3.5-flash-lite,gemini-3.1-flash-lite,gemini-flash-lite-latest,gemini-3.1-flash-lite-preview,gemini-3-flash-preview,gemini-3.8-flash'
            ))
        ))),
        'multimodal_models' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env(
                'GEMINI_MULTIMODAL_MODELS',
                'gemini-3.5-flash-lite,gemini-3.1-flash-lite,gemini-flash-lite-latest,gemini-3-flash-preview,gemini-3.1-flash-lite-preview,gemini-3.8-flash'
            ))
        ))),
        'timeout_seconds' => (int) env('GEMINI_TIMEOUT_SECONDS', 15),
        'cooldown_seconds' => (int) env('GEMINI_COOLDOWN_SECONDS', 60),
        'max_tool_hops' => (int) env('GEMINI_MAX_TOOL_HOPS', 5),
        'temperature' => (float) env('GEMINI_TEMPERATURE', 0.30),
        'max_output_tokens' => (int) env('GEMINI_MAX_OUTPUT_TOKENS', 450),
    ],

    // Optional OpenAI-compatible cross-provider fallback (Groq / OpenRouter / Cloudflare AI).
    'fallback_llm' => [
        'base_url' => env('BOT_FALLBACK_LLM_BASE_URL'),
        'api_key' => env('BOT_FALLBACK_LLM_API_KEY'),
        'model' => env('BOT_FALLBACK_LLM_MODEL'),
        'timeout_seconds' => (int) env('BOT_FALLBACK_LLM_TIMEOUT', 15),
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
        // Keep false unless this app is configured as Primary Receiver in Meta Conversation Routing.
        // Using DB-level human_handoff + is_echo avoids 24h Meta thread_owner lockouts!
        'use_handover_protocol' => (bool) env('BOT_USE_META_HANDOVER', false),
        'require_signature' => (bool) env('META_REQUIRE_SIGNATURE', true),
    ],

    'whatsapp' => [
        'enabled' => (bool) env('WHATSAPP_BOT_ENABLED', false),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'verify_token' => env('WHATSAPP_WEBHOOK_VERIFY_TOKEN', env('META_WEBHOOK_VERIFY_TOKEN')),
    ],

    'telegram' => [
        'enabled' => (bool) env('TELEGRAM_ALERTS_ENABLED', true),
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'owner_chat_id' => env('TELEGRAM_OWNER_CHAT_ID', '848942559'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
    ],

    'comments' => [
        'enabled' => (bool) env('BOT_COMMENTS_ENABLED', true),
        'auto_hide_spam' => (bool) env('BOT_COMMENTS_AUTO_HIDE_SPAM', true),
        'auto_hide_pii' => (bool) env('BOT_COMMENTS_AUTO_HIDE_PII', true),
        'dm_on_buyer_intent' => (bool) env('BOT_COMMENTS_DM_ON_BUYER_INTENT', true),
        'reply_to_questions' => (bool) env('BOT_COMMENTS_AI_QUESTIONS', true),
    ],

    'social_publish' => [
        // approval (Telegram confirm buttons) | auto (publish immediately) | off
        'auto_post_mode' => env('BOT_AUTO_POST_MODE', 'approval'),
    ],

    'capi' => [
        'enabled' => (bool) env('META_CAPI_ENABLED', true),
        'pixel_id' => env('META_PIXEL_ID'),
        'access_token' => env('META_CAPI_ACCESS_TOKEN', env('META_PAGE_ACCESS_TOKEN')),
        'test_event_code' => env('META_CAPI_TEST_EVENT_CODE'),
    ],

    'instagram' => [
        'enabled' => (bool) env('INSTAGRAM_BOT_ENABLED', false),
        'account_id' => env('INSTAGRAM_ACCOUNT_ID'),
        'access_token' => env('INSTAGRAM_ACCESS_TOKEN', env('META_PAGE_ACCESS_TOKEN')),
        'verify_token' => env('INSTAGRAM_WEBHOOK_VERIFY_TOKEN', env('META_WEBHOOK_VERIFY_TOKEN')),
    ],

    'support' => [
        'hours_en' => env('BOT_SUPPORT_HOURS_EN', '10:00 AM – 10:00 PM (BST, Bangladesh Time)'),
        'hours_bn' => env('BOT_SUPPORT_HOURS_BN', 'সকাল ১০টা – রাত ১০টা (বাংলাদেশ সময়)'),
        'open_hour_bst' => (int) env('BOT_SUPPORT_OPEN_HOUR_BST', 10),
        'close_hour_bst' => (int) env('BOT_SUPPORT_CLOSE_HOUR_BST', 22),
        'email' => env('BOT_SUPPORT_EMAIL', 'support@vynixcore.top'),
        'phone' => env('BOT_SUPPORT_PHONE', '+880 1700-000000'),
    ],

    'limits' => [
        'debounce_seconds' => (int) env('BOT_DEBOUNCE_SECONDS', 3),
        'max_history_messages' => (int) env('BOT_MAX_HISTORY_MESSAGES', 10),
        'max_input_chars' => (int) env('BOT_MAX_INPUT_CHARS', 1000),
        'per_user_per_minute' => (int) env('BOT_RATE_LIMIT_PER_MINUTE', 8),
        'per_user_per_day' => (int) env('BOT_RATE_LIMIT_PER_DAY', 35),
        'global_per_day' => (int) env('BOT_GLOBAL_DAILY_CAP', 1200),
        'off_topic_max_strikes' => (int) env('BOT_OFF_TOPIC_MAX_STRIKES', 3),
        'off_topic_cooldown_minutes' => (int) env('BOT_OFF_TOPIC_COOLDOWN_MINUTES', 30),
        'alert_on_first_strike' => (bool) env('BOT_ALERT_ON_FIRST_STRIKE', true),
        'messaging_window_hours' => 24,
    ],
];
