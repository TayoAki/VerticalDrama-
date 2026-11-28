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

];
