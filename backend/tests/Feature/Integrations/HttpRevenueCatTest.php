<?php

declare(strict_types=1);

use App\Integrations\RevenueCat\HttpRevenueCat;
use App\Integrations\RevenueCat\RevenueCatUnavailable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/*
 * The real RevenueCat adapter against REST API v1's Get or Create Customer
 * (GET /v1/subscribers/{app_user_id}), with fixture responses shaped like
 * RevenueCat's API reference (tests/Fixtures/RevenueCat). Everything else uses
 * FakeRevenueCat.
 */

const RC_APP_USER = '9f3c2b1a-0000-4000-8000-0000000000a1';

function httpRevenueCat(): HttpRevenueCat
{
    return new HttpRevenueCat(secretApiKey: 'sk_test_secret', plusEntitlementId: 'plus');
}

function revenueCatFixture(string $name): array
{
    return json_decode(file_get_contents(base_path("tests/Fixtures/RevenueCat/{$name}.json")), true, flags: JSON_THROW_ON_ERROR);
}

function respondWith(string $fixture, int $status = 200): void
{
    Http::fake(['api.revenuecat.com/*' => Http::response(revenueCatFixture($fixture), $status)]);
}

it('asks for the customer with the secret key', function () {
    respondWith('subscriber-renewing');

    httpRevenueCat()->plusFor(RC_APP_USER);

    Http::assertSent(fn (Request $request) => $request->method() === 'GET'
        && $request->url() === 'https://api.revenuecat.com/v1/subscribers/'.RC_APP_USER
        && $request->header('Authorization') === ['Bearer sk_test_secret']
        && ! $request->hasHeader('X-Platform'));
});

it('reads a renewing subscription', function (string $fixture) {
    respondWith($fixture);

    $plus = httpRevenueCat()->plusFor(RC_APP_USER);

    expect($plus->expiresAt?->toIso8601ZuluString())->toBe('2026-12-08T12:00:00Z')
        ->and($plus->productId)->toBe('headcanon_plus_weekly')
        ->and($plus->willRenew)->toBeTrue()
        ->and($plus->asOf->format('Y-m-d H:i:s.v'))->toBe('2026-12-01 12:00:30.123');
})->with([
    'on the App Store' => ['subscriber-renewing'],
    'on Google Play, with a base plan' => ['subscriber-play-renewing'],
]);

it('reads a subscription the customer cancelled as not renewing', function () {
    respondWith('subscriber-cancelled');

    $plus = httpRevenueCat()->plusFor(RC_APP_USER);

    expect($plus->expiresAt?->toIso8601ZuluString())->toBe('2026-12-08T12:00:00Z')
        ->and($plus->willRenew)->toBeFalse();
});

it('keeps Plus until the grace period ends while the store retries a failed charge', function () {
    respondWith('subscriber-grace-period');

    $plus = httpRevenueCat()->plusFor(RC_APP_USER);

    expect($plus->expiresAt?->toIso8601ZuluString())->toBe('2026-12-04T11:00:00Z')
        ->and($plus->willRenew)->toBeFalse();
});

it('reads a customer RevenueCat has just created as having no Plus', function () {
    respondWith('subscriber-new', 201);

    $plus = httpRevenueCat()->plusFor(RC_APP_USER);

    expect($plus->expiresAt)->toBeNull()
        ->and($plus->productId)->toBeNull()
        ->and($plus->willRenew)->toBeFalse();
});

it('says RevenueCat is unavailable when it refuses or fails the request', function (int $status) {
    Http::fake(['api.revenuecat.com/*' => Http::response(['code' => 7225, 'message' => 'Invalid API key.'], $status)]);

    httpRevenueCat()->plusFor(RC_APP_USER);
})->with([401, 429, 500])->throws(RevenueCatUnavailable::class);

it('says RevenueCat is unavailable when it can’t be reached', function () {
    Http::fake(['api.revenuecat.com/*' => Http::failedConnection()]);

    httpRevenueCat()->plusFor(RC_APP_USER);
})->throws(RevenueCatUnavailable::class);
