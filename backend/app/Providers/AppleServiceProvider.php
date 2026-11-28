<?php

declare(strict_types=1);

namespace App\Providers;

use App\Integrations\Apple\AppleId;
use App\Integrations\Apple\HttpAppleId;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;

/**
 * Binds Sign in with Apple to the adapter that checks identity tokens against
 * Apple's keys. Tests swap in `FakeAppleId`.
 */
final class AppleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AppleId::class, fn () => new HttpAppleId(
            // A native app's tokens are issued to its bundle id.
            audience: (string) config('headcanon.app_links.ios_bundle_id'),
            cache: Cache::store(),
        ));
    }
}
