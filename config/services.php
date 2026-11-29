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
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Lapisan AI (provider-agnostic)
    |--------------------------------------------------------------------------
    |
    | AI_DRIVER menentukan penyedia utama. Bila penyedia utama gagal
    | (timeout, kuota habis, internet mati), sistem otomatis jatuh ke
    | AI_FALLBACK_DRIVER sehingga demo tidak pernah mati total.
    |
    */

    'ai' => [
        'driver' => env('AI_DRIVER', 'llm'),
        'fallback_driver' => env('AI_FALLBACK_DRIVER', 'rule_based'),
        'confidence_threshold' => (float) env('AI_CONFIDENCE_THRESHOLD', 0.7),

        'llm' => [
            'base_url' => rtrim((string) env('AI_BASE_URL', ''), '/'),
            'api_key' => env('AI_API_KEY'),
            'model' => env('AI_MODEL', 'claude-sonnet-4-6-free'),
            'timeout' => (int) env('AI_TIMEOUT', 15),
        ],
    ],

];
