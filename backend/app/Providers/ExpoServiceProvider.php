<?php

declare(strict_types=1);

namespace App\Providers;

use App\Integrations\Expo\ExpoPush;
use App\Integrations\Expo\HttpExpoPush;
use Illuminate\Support\ServiceProvider;

/**
 * Binds Expo push to its HTTP adapter. Tests swap in `FakeExpoPush`.
 */
final class ExpoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ExpoPush::class, fn () => new HttpExpoPush(
            accessToken: config('services.expo.access_token') ?: null,
        ));
    }
}
