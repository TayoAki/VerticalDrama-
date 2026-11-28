<?php

declare(strict_types=1);

use App\Providers\AppleServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\BunnyServiceProvider;
use App\Providers\ExpoServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\RevenueCatServiceProvider;

return [
    AppServiceProvider::class,
    AppleServiceProvider::class,
    BunnyServiceProvider::class,
    ExpoServiceProvider::class,
    RevenueCatServiceProvider::class,
    AdminPanelProvider::class,
];
