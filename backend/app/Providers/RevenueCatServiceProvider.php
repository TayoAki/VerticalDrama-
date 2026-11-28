<?php

declare(strict_types=1);

namespace App\Providers;

use App\Integrations\RevenueCat\HttpRevenueCat;
use App\Integrations\RevenueCat\RevenueCat;
use App\Integrations\RevenueCat\RevenueCatWebhook;
use Illuminate\Support\ServiceProvider;

/**
 * Binds RevenueCat, the source of truth for Plus (ADR 0003), to its HTTP
 * adapter. Tests swap in `FakeRevenueCat`.
 */
final class RevenueCatServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RevenueCat::class, fn () => new HttpRevenueCat(
            secretApiKey: (string) config('services.revenuecat.secret_api_key'),
            plusEntitlementId: (string) config('services.revenuecat.entitlement_id'),
        ));

        $this->app->bind(RevenueCatWebhook::class, fn () => new RevenueCatWebhook(
            config('services.revenuecat.webhook_auth'),
        ));
    }
}
