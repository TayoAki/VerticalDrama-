<?php

declare(strict_types=1);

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

    // Bunny Stream holds every Cut's video (ADR 0002). See backend/.env.example.
    'bunny_stream' => [
        'library_id' => env('BUNNY_STREAM_LIBRARY_ID'),
        'api_key' => env('BUNNY_STREAM_API_KEY'),
        'readonly_api_key' => env('BUNNY_STREAM_READONLY_API_KEY'),
        'cdn_host' => env('BUNNY_STREAM_CDN_HOST'),
        'token_key' => env('BUNNY_STREAM_TOKEN_KEY'),
    ],

    // RevenueCat is the source of truth for Plus (ADR 0003). See backend/.env.example.
    'revenuecat' => [
        // The exact Authorization header value RevenueCat sends with each webhook.
        'webhook_auth' => env('REVENUECAT_WEBHOOK_AUTH'),
        // A secret API key for REST API v1 (GET /v1/subscribers/{app_user_id}).
        'secret_api_key' => env('REVENUECAT_SECRET_API_KEY'),
        'entitlement_id' => env('REVENUECAT_ENTITLEMENT_ID', 'plus'),
    ],

    // Expo's push service sends Reminder and "Your ending dropped" pushes. See backend/.env.example.
    'expo' => [
        'access_token' => env('EXPO_ACCESS_TOKEN'),
    ],

    // Sign in with Apple's key, for revoking a deleted account's sign-in through
    // Apple's REST API (with APPLE_TEAM_ID). Optional; see backend/.env.example.
    'apple' => [
        'sign_in_key_id' => env('APPLE_SIGN_IN_KEY_ID'),
        'sign_in_private_key' => env('APPLE_SIGN_IN_PRIVATE_KEY'),
    ],

    // Meta ads attribution. The web landing page loads the Pixel only when it's set.
    'meta' => [
        'pixel_id' => env('META_PIXEL_ID'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
