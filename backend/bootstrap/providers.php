<?php

use App\Providers\AppServiceProvider;
use App\Providers\BunnyServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\RevenueCatServiceProvider;

return [
    AppServiceProvider::class,
    BunnyServiceProvider::class,
    RevenueCatServiceProvider::class,
    AdminPanelProvider::class,
];
