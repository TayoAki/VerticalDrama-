<?php

use App\Providers\AppServiceProvider;
use App\Providers\BunnyServiceProvider;
use App\Providers\Filament\AdminPanelProvider;

return [
    AppServiceProvider::class,
    BunnyServiceProvider::class,
    AdminPanelProvider::class,
];
