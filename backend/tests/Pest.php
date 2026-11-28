<?php

declare(strict_types=1);

use App\Integrations\Bunny\BunnyStream;
use App\Integrations\Bunny\FakeBunnyStream;
use App\Integrations\Expo\ExpoPush;
use App\Integrations\Expo\FakeExpoPush;
use App\Integrations\RevenueCat\FakeRevenueCat;
use App\Integrations\RevenueCat\RevenueCat;
use App\Models\Viewer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Authenticate the next API requests as a Viewer (a fresh one unless given).
 */
function actingAsViewer(?Viewer $viewer = null): Viewer
{
    $viewer ??= Viewer::factory()->create();

    Sanctum::actingAs($viewer, guard: 'sanctum');

    return $viewer;
}

/**
 * The fake Bunny Stream library every test runs against (bound in TestCase).
 */
function bunny(): FakeBunnyStream
{
    return app(BunnyStream::class);
}

/**
 * The fake RevenueCat project every test runs against (bound in TestCase).
 */
function revenueCat(): FakeRevenueCat
{
    return app(RevenueCat::class);
}

/**
 * The fake Expo push service every test runs against (bound in TestCase).
 */
function expoPush(): FakeExpoPush
{
    return app(ExpoPush::class);
}
