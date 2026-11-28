<?php

declare(strict_types=1);

namespace Tests;

use App\Integrations\Apple\AppleId;
use App\Integrations\Apple\FakeAppleId;
use App\Integrations\Bunny\BunnyStream;
use App\Integrations\Bunny\FakeBunnyStream;
use App\Integrations\Expo\ExpoPush;
use App\Integrations\Expo\FakeExpoPush;
use App\Integrations\RevenueCat\FakeRevenueCat;
use App\Integrations\RevenueCat\RevenueCat;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Vendors are boundaries: every test talks to fakes, and a real HTTP call fails the test.
        Http::preventStrayRequests();
        $this->app->instance(BunnyStream::class, new FakeBunnyStream);
        $this->app->instance(RevenueCat::class, new FakeRevenueCat);
        $this->app->instance(AppleId::class, new FakeAppleId);
        $this->app->instance(ExpoPush::class, new FakeExpoPush);
    }
}
