<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    'midtrans' => [
        'server_key'    => trim((string) env('MIDTRANS_SERVER_KEY', '')),
        'client_key'    => trim((string) env('MIDTRANS_CLIENT_KEY', '')),
        'merchant_id'   => trim((string) env('MIDTRANS_MERCHANT_ID', '')),
        'is_production' => filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN),
        'snap_url'      => env(
            'MIDTRANS_SNAP_URL',
            filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN)
                ? 'https://app.midtrans.com/snap/snap.js'
                : 'https://app.sandbox.midtrans.com/snap/snap.js'
        ),
        'platform_fee_percent' => (float) env('PLATFORM_FEE_PERCENT', 5),
        'platform_fee_flat'    => (int) env('PLATFORM_FEE_FLAT', 0),
    ],

    'google' => [
        'client_id'             => env('GOOGLE_CLIENT_ID'),
        'client_secret'         => env('GOOGLE_CLIENT_SECRET'),
        'redirect_uri'          => env('GOOGLE_REDIRECT_URI', rtrim(env('APP_URL', 'http://localhost:8000'), '/') . '/api/auth/google/callback'),
        'frontend_redirect_uri' => env('GOOGLE_FRONTEND_REDIRECT_URI', rtrim(env('FRONTEND_URL', 'http://localhost:5173'), '/') . '/auth/google/callback'),
    ],

    'whatsapp' => [
        'provider'     => env('WHATSAPP_PROVIDER', 'fonnte'),
        'api_token'    => env('WHATSAPP_API_TOKEN', ''),
        'api_url'      => env('WHATSAPP_API_URL', 'https://api.fonnte.com/send'),
        'frontend_url' => env('FRONTEND_URL', 'http://localhost:3000'),
    ],

    'cron' => [
        'secret' => env('CRON_SECRET', ''),
    ],

];
