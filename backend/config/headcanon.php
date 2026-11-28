<?php

declare(strict_types=1);

return [

    /*
    | The first Staff member, created by `php artisan db:seed`. Change the
    | password in the admin after the first sign-in.
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Headcanon Staff'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    | Where Cut files Staff upload wait until a queued job streams them to
    | Bunny. The web app and the queue worker must both reach this disk, so on
    | Laravel Cloud use an object storage bucket rather than `local`.
    */
    'cut_uploads_disk' => env('CUT_UPLOADS_DISK', 'local'),

    /*
    | Where Viewers, rights holders and App Review reach a person: shown on
    | /support (the app's Help row and App Store Connect's Support URL), and
    | on /terms and /privacy.
    */
    'support_email' => env('SUPPORT_EMAIL') ?: null,

    /*
    | How Headcanon links (/s/{slug}/e/{number}) reach the app: the files iOS
    | and Android check before opening them in the app, and the store pages the
    | web landing page sends people to when the app isn't installed. The store
    | ids default to mobile/app.config.ts's com.headcanon.app.
    */
    'app_links' => [
        'apple_team_id' => env('APPLE_TEAM_ID'),
        'ios_bundle_id' => env('IOS_BUNDLE_ID') ?: 'com.headcanon.app',
        'android_package' => env('ANDROID_PACKAGE') ?: 'com.headcanon.app',
        // Comma-separated, as Play Console and `eas credentials` show them.
        'android_sha256_cert_fingerprints' => env('ANDROID_SHA256_CERT_FINGERPRINTS', ''),
        // The app's custom URL scheme (`scheme` in mobile/app.config.ts).
        'scheme' => 'headcanon',
        'app_store_url' => env('APP_STORE_URL'),
        'play_store_url' => env('PLAY_STORE_URL'),
        // Optional: a second host (such as open.example.com) serving this app,
        // for the iPhone button. Safari opens a universal link in the app only
        // when it points at another domain than the page's.
        'cta_host' => env('APP_LINK_CTA_HOST'),
    ],

];
