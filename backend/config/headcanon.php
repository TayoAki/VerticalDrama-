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

];
