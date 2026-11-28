<?php

declare(strict_types=1);

use App\Integrations\Apple\AppleId;
use App\Integrations\Apple\FakeAppleId;
use App\Integrations\Bunny\BunnyStream;
use App\Integrations\Bunny\FakeBunnyStream;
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
 * Sends the next API requests with this bearer token (or none), as the app
 * would. The guard otherwise remembers the Viewer the previous request
 * authenticated for the rest of the test, whatever token comes next.
 */
function withViewerToken(?string $token): TestCase
{
    app('auth')->forgetGuards();

    return $token === null ? test()->withoutToken() : test()->withToken($token);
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
 * The fake Sign in with Apple every test runs against (bound in TestCase).
 */
function appleId(): FakeAppleId
{
    return app(AppleId::class);
}
