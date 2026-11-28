<?php

declare(strict_types=1);

namespace App\Providers;

use App\Integrations\Apple\AppleId;
use App\Integrations\Apple\HttpAppleId;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;

/**
 * Binds Sign in with Apple to the adapter that checks identity tokens against
 * Apple's keys and, with the Sign in with Apple key, exchanges and revokes
 * tokens. Tests swap in `FakeAppleId`.
 */
final class AppleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AppleId::class, fn () => new HttpAppleId(
            // A native app's tokens are issued to its bundle id.
            audience: (string) config('headcanon.app_links.ios_bundle_id'),
            cache: Cache::store(),
            teamId: config('headcanon.app_links.apple_team_id') ?: null,
            keyId: config('services.apple.sign_in_key_id') ?: null,
            privateKey: config('services.apple.sign_in_private_key') ?: null,
        ));
    }
}
