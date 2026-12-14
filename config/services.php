<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'chatbot' => [
        'provider' => env('CHATBOT_PROVIDER', 'gemini'),
        'api_key' => env('CHATBOT_API_KEY'),
        'model' => env('CHATBOT_MODEL', 'gemini-3.5-flash-lite'),
        'base_url' => env('CHATBOT_BASE_URL'),
        'timeout' => (int) env('CHATBOT_TIMEOUT', 20),
        'max_history' => (int) env('CHATBOT_MAX_HISTORY', 10),
        'rate_limit_per_minute' => (int) env('CHATBOT_RATE_LIMIT', 15),
    ],

];
