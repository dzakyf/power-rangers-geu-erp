<?php

return [
    /*
    |--------------------------------------------------------------------------
    | GA notification email
    |--------------------------------------------------------------------------
    | In-app notifications are always written to the `notification` table.
    | Email is attempted through Laravel Mail only when GA_EMAIL_NOTIFICATIONS
    | is explicitly set to true in .env and the application is not running
    | under the testing environment. Defaulted to false to prevent HTTP timeout
    | when SMTP is unreachable or unauthenticated in local development.
    */
    'email_notifications' => env('GA_EMAIL_NOTIFICATIONS', false),

    /*
    |--------------------------------------------------------------------------
    | IT Maintenance Automatic Notifications (WhatsApp / Telegram / Email)
    |--------------------------------------------------------------------------
    | Runtime settings are stored encrypted in `it_notification_setting` and
    | fall back to these environment defaults when not configured in DB.
    */
    'it_notifications' => [
        'whatsapp_webhook_url' => env('IT_NOTIFY_WHATSAPP_WEBHOOK_URL', ''),
        'whatsapp_token'       => env('IT_NOTIFY_WHATSAPP_TOKEN', ''),
        'telegram_bot_token'   => env('IT_NOTIFY_TELEGRAM_BOT_TOKEN', ''),
        'telegram_chat_id'     => env('IT_NOTIFY_TELEGRAM_CHAT_ID', ''),
        'email_enabled'        => env('IT_NOTIFY_EMAIL_ENABLED', env('GA_EMAIL_NOTIFICATIONS', false)),
        'http_timeout'         => (int) env('IT_NOTIFY_HTTP_TIMEOUT', 4),
    ],
];
