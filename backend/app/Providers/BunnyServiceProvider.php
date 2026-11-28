<?php

declare(strict_types=1);

namespace App\Providers;

use App\Integrations\Bunny\BunnyStream;
use App\Integrations\Bunny\BunnyWebhook;
use App\Integrations\Bunny\HttpBunnyStream;
use Illuminate\Support\ServiceProvider;

/**
 * Binds Bunny Stream to its HTTP adapter. Tests swap in `FakeBunnyStream`.
 */
final class BunnyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(BunnyStream::class, fn () => new HttpBunnyStream(
            libraryId: (string) config('services.bunny_stream.library_id'),
            apiKey: (string) config('services.bunny_stream.api_key'),
            cdnHost: (string) config('services.bunny_stream.cdn_host'),
            tokenKey: (string) config('services.bunny_stream.token_key'),
        ));

        $this->app->bind(BunnyWebhook::class, fn () => new BunnyWebhook(
            config('services.bunny_stream.readonly_api_key'),
        ));
    }
}
