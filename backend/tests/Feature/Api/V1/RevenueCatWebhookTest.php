<?php

declare(strict_types=1);

use App\Filament\Pages\PartnerRevenue;
use App\Models\Episode;
use App\Models\Series;
use App\Models\User;
use App\Models\Viewer;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

/*
 * RevenueCat reports every change to a Viewer's Plus to
 * POST /api/v1/webhooks/revenuecat, and the backend mirrors it onto the Viewer
 * (ADR 0003). The app user id is the Viewer's UUID; the entitlement is `plus`.
 */

const REVENUECAT_WEBHOOK_AUTH = 'Bearer test-webhook-secret';

/** The Viewer the fixture events are about. */
const PLUS_VIEWER_ID = '9f3c2b1a-0000-4000-8000-0000000000a1';

/**
 * POSTs one event the way RevenueCat does, with the Authorization header set
 * in its dashboard (or another header, or none).
 *
 * @param  array<string, mixed>  $event
 */
function deliverRevenueCatEvent(array $event, ?string $authorization = REVENUECAT_WEBHOOK_AUTH): TestResponse
{
    $headers = $authorization === null ? [] : ['Authorization' => $authorization];

    return test()->postJson('/api/v1/webhooks/revenuecat', ['api_version' => '1.0', 'event' => $event], $headers);
}

/**
 * RevenueCat's event of the given type for an app user, based on the recorded
 * INITIAL_PURCHASE fixture (bought 2026-12-01 12:00, expiring a week later).
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function revenueCatEvent(string $type, string $appUserId = PLUS_VIEWER_ID, array $overrides = []): array
{
    $fixture = json_decode(
        file_get_contents(base_path('tests/Fixtures/RevenueCat/webhook-initial-purchase.json')),
        true,
        flags: JSON_THROW_ON_ERROR,
    );

    return [
        ...$fixture['event'],
        'id' => (string) Str::uuid(),
        'type' => $type,
        'app_user_id' => $appUserId,
        'original_app_user_id' => $appUserId,
        'aliases' => [$appUserId],
        ...$overrides,
    ];
}

/** Unix milliseconds for a UTC time, as RevenueCat's `*_ms` fields carry it. */
function revenueCatMs(string $time): int
{
    return (int) (new DateTimeImmutable($time, new DateTimeZone('UTC')))->format('Uv');
}

/**
 * What GET /me tells the Viewer about their Plus right now.
 *
 * @return array{has_plus: bool, plus_expires_at: ?string, plus_will_renew: bool}
 */
function plusOnMe(Viewer $viewer): array
{
    actingAsViewer($viewer->fresh());
    $me = test()->getJson('/api/v1/me')->assertOk()->json('viewer');

    return [
        'has_plus' => $me['has_plus'],
        'plus_expires_at' => $me['plus_expires_at'],
        'plus_will_renew' => $me['plus_will_renew'],
    ];
}

/**
 * The Partner revenue report's rows by Series for one day, as Staff read them
 * in the CMS: Series, Partner, share, subscriptions started, gross revenue
 * and Partner share. The webhook's log of events is what the report sums.
 *
 * @return list<list<string>>
 */
function seriesRevenueOn(string $day): array
{
    test()->actingAs(User::factory()->create());
    $page = Livewire::test(PartnerRevenue::class)->fillForm(['first_day' => $day, 'last_day' => $day]);

    // Without the heading and the Total row.
    return array_slice(revenueTable($page, 'Revenue by Series'), 1, -1);
}

beforeEach(function () {
    config(['services.revenuecat.webhook_auth' => REVENUECAT_WEBHOOK_AUTH]);
    $this->travelTo('2026-12-01 12:00:05');
    $this->viewer = Viewer::factory()->create(['id' => PLUS_VIEWER_ID]);
});

it('turns Plus on when RevenueCat reports the first purchase', function () {
    deliverRevenueCatEvent(revenueCatEvent('INITIAL_PURCHASE'))->assertOk();

    expect(plusOnMe($this->viewer))->toBe([
        'has_plus' => true,
        'plus_expires_at' => '2026-12-08T12:00:00.000000Z',
        'plus_will_renew' => true,
    ]);
});

it('refuses a delivery without the Authorization header set in RevenueCat', function (?string $authorization) {
    deliverRevenueCatEvent(revenueCatEvent('INITIAL_PURCHASE'), $authorization)->assertUnauthorized();

    expect(plusOnMe($this->viewer)['has_plus'])->toBeFalse();
})->with([
    'no header' => [null],
    'a different secret' => ['Bearer not-the-secret'],
    'the secret without its scheme' => ['test-webhook-secret'],
]);

it('refuses every delivery while no Authorization value is configured', function () {
    config(['services.revenuecat.webhook_auth' => null]);

    deliverRevenueCatEvent(revenueCatEvent('INITIAL_PURCHASE'), '')->assertUnauthorized();
});

it('mirrors each kind of change RevenueCat reports onto the Viewer', function (string $type, array $fields, bool $wasRenewing, array $expected) {
    $this->viewer->forceFill([
        'plus_expires_at' => '2026-12-08 12:00:00',
        'plus_product_id' => 'headcanon_plus_weekly',
        'plus_will_renew' => $wasRenewing,
    ])->save();

    deliverRevenueCatEvent(revenueCatEvent($type, overrides: $fields))->assertOk();

    expect(plusOnMe($this->viewer))->toBe($expected);
})->with([
    'a renewal' => ['RENEWAL', ['expiration_at_ms' => revenueCatMs('2026-12-15 12:00:00')], true,
        ['has_plus' => true, 'plus_expires_at' => '2026-12-15T12:00:00.000000Z', 'plus_will_renew' => true]],
    'turning off auto-renew' => ['CANCELLATION', ['cancel_reason' => 'UNSUBSCRIBE', 'expiration_at_ms' => revenueCatMs('2026-12-08 12:00:00')], true,
        ['has_plus' => true, 'plus_expires_at' => '2026-12-08T12:00:00.000000Z', 'plus_will_renew' => false]],
    'a refund, which RevenueCat expires at once' => ['CANCELLATION', ['cancel_reason' => 'CUSTOMER_SUPPORT', 'price' => -8.99, 'expiration_at_ms' => revenueCatMs('2026-12-01 11:59:00')], true,
        ['has_plus' => false, 'plus_expires_at' => '2026-12-01T11:59:00.000000Z', 'plus_will_renew' => false]],
    'turning auto-renew back on' => ['UNCANCELLATION', ['expiration_at_ms' => revenueCatMs('2026-12-08 12:00:00')], false,
        ['has_plus' => true, 'plus_expires_at' => '2026-12-08T12:00:00.000000Z', 'plus_will_renew' => true]],
    'a change of product' => ['PRODUCT_CHANGE', ['new_product_id' => 'headcanon_plus_weekly_v2', 'expiration_at_ms' => revenueCatMs('2026-12-08 12:00:00')], true,
        ['has_plus' => true, 'plus_expires_at' => '2026-12-08T12:00:00.000000Z', 'plus_will_renew' => true]],
    'a period pushed back' => ['SUBSCRIPTION_EXTENDED', ['expiration_at_ms' => revenueCatMs('2026-12-10 12:00:00')], true,
        ['has_plus' => true, 'plus_expires_at' => '2026-12-10T12:00:00.000000Z', 'plus_will_renew' => true]],
    'an expiry' => ['EXPIRATION', ['expiration_reason' => 'UNSUBSCRIBE', 'expiration_at_ms' => revenueCatMs('2026-12-01 11:00:00')], false,
        ['has_plus' => false, 'plus_expires_at' => '2026-12-01T11:00:00.000000Z', 'plus_will_renew' => false]],
    'a failed charge during a grace period' => ['BILLING_ISSUE', ['expiration_at_ms' => revenueCatMs('2026-12-01 11:00:00'), 'grace_period_expiration_at_ms' => revenueCatMs('2026-12-04 11:00:00')], true,
        ['has_plus' => true, 'plus_expires_at' => '2026-12-04T11:00:00.000000Z', 'plus_will_renew' => false]],
    'a failed charge with no grace period' => ['BILLING_ISSUE', ['expiration_at_ms' => revenueCatMs('2026-12-01 11:00:00'), 'grace_period_expiration_at_ms' => null], true,
        ['has_plus' => false, 'plus_expires_at' => '2026-12-01T11:00:00.000000Z', 'plus_will_renew' => false]],
]);

it('leaves Plus as it is for events that don’t change it', function (string $type) {
    $this->viewer->forceFill(['plus_expires_at' => '2026-12-08 12:00:00', 'plus_will_renew' => true])->save();

    deliverRevenueCatEvent(revenueCatEvent($type, overrides: ['expiration_at_ms' => revenueCatMs('2026-12-01 11:00:00')]))
        ->assertOk();

    expect(plusOnMe($this->viewer))->toBe([
        'has_plus' => true,
        'plus_expires_at' => '2026-12-08T12:00:00.000000Z',
        'plus_will_renew' => true,
    ]);
})->with(['TEST', 'SUBSCRIPTION_PAUSED', 'NON_RENEWING_PURCHASE', 'EXPERIMENT_ENROLLMENT']);

it('credits each sale to the Series whose paywall sold Plus, in the Partner revenue report', function () {
    $series = Series::factory()->live()->create(['title' => 'Miss Malfoid']);
    $paywallSeries = ['paywall_series' => ['value' => (string) $series->id, 'updated_at_ms' => revenueCatMs('2026-12-01 11:59:50')]];

    deliverRevenueCatEvent(revenueCatEvent('INITIAL_PURCHASE', overrides: ['subscriber_attributes' => $paywallSeries]))->assertOk();
    // App Review buying in the sandbox earns nothing.
    deliverRevenueCatEvent(revenueCatEvent('INITIAL_PURCHASE', overrides: ['subscriber_attributes' => $paywallSeries, 'environment' => 'SANDBOX']))->assertOk();

    // The fixture's event happened at 12:00:01 on 1 December, for $8.99.
    expect(seriesRevenueOn('2026-12-01'))->toBe([['Miss Malfoid', '—', '—', '1', '$8.99', '—']])
        ->and(seriesRevenueOn('2026-11-30'))->toBe([]);
});

it('credits no Series when the paywall_series attribute doesn’t name one', function (?array $attributes) {
    Series::factory()->live()->create(['id' => 7]);

    deliverRevenueCatEvent(revenueCatEvent('RENEWAL', overrides: ['subscriber_attributes' => $attributes]))->assertOk();

    expect(seriesRevenueOn('2026-12-01'))->toBe([['No Series recorded', '—', '—', '0', '$8.99', '—']]);
})->with([
    'no attributes' => [null],
    'other attributes only' => [['$email' => ['value' => 'fan@example.com', 'updated_at_ms' => 1]]],
    'a Series that doesn’t exist' => [['paywall_series' => ['value' => '999', 'updated_at_ms' => 1]]],
    'not an id' => [['paywall_series' => ['value' => 'miss-malfoid', 'updated_at_ms' => 1]]],
]);

it('applies and logs an event RevenueCat delivers twice only once', function () {
    $purchase = revenueCatEvent('INITIAL_PURCHASE');
    deliverRevenueCatEvent($purchase)->assertOk();
    deliverRevenueCatEvent(revenueCatEvent('CANCELLATION', overrides: [
        'cancel_reason' => 'UNSUBSCRIBE',
        'price' => 0,
        'event_timestamp_ms' => revenueCatMs('2026-12-01 12:00:03'),
    ]))->assertOk();

    deliverRevenueCatEvent($purchase)->assertOk();

    // One subscription started, and the unsubscribe carries no price.
    expect(plusOnMe($this->viewer)['plus_will_renew'])->toBeFalse()
        ->and(seriesRevenueOn('2026-12-01'))->toBe([['No Series recorded', '—', '—', '1', '$8.99', '—']]);
});

it('acknowledges and counts a sale to an app user who isn’t a Viewer', function (string $appUserId) {
    deliverRevenueCatEvent(revenueCatEvent('INITIAL_PURCHASE', $appUserId))->assertOk();

    expect(plusOnMe($this->viewer)['has_plus'])->toBeFalse()
        ->and(seriesRevenueOn('2026-12-01'))->toBe([['No Series recorded', '—', '—', '1', '$8.99', '—']]);
})->with([
    'an unknown UUID' => ['0b7e5c1d-0000-4000-8000-00000000ffff'],
    'a RevenueCat anonymous id' => ['$RCAnonymousID:8069238d6049ce87cc529853916d624c'],
]);

it('finds the Viewer among the customer’s aliases when RevenueCat last saw an anonymous id', function () {
    $anonymous = '$RCAnonymousID:12345678123412341234123456789123';

    deliverRevenueCatEvent(revenueCatEvent('INITIAL_PURCHASE', $anonymous, ['aliases' => [$anonymous, PLUS_VIEWER_ID]]))
        ->assertOk();

    expect(plusOnMe($this->viewer)['has_plus'])->toBeTrue();
});

it('mirrors Plus onto every Viewer one RevenueCat customer has been', function () {
    $other = Viewer::factory()->create(['id' => 'f17e5c1d-0000-4000-8000-0000000000b2']);

    deliverRevenueCatEvent(revenueCatEvent('INITIAL_PURCHASE', $other->id, ['aliases' => [$other->id, PLUS_VIEWER_ID]]))
        ->assertOk();

    expect(plusOnMe($this->viewer)['has_plus'])->toBeTrue()
        ->and(plusOnMe($other)['has_plus'])->toBeTrue();
});

it('ignores an event older than the change it last mirrored, as a late retry would be', function () {
    deliverRevenueCatEvent(revenueCatEvent('RENEWAL', overrides: [
        'event_timestamp_ms' => revenueCatMs('2026-12-01 12:00:03'),
        'expiration_at_ms' => revenueCatMs('2026-12-15 12:00:00'),
    ]))->assertOk();

    // RevenueCat retries an event our server failed to take; this one was generated before the renewal.
    deliverRevenueCatEvent(revenueCatEvent('EXPIRATION', overrides: [
        'event_timestamp_ms' => revenueCatMs('2026-12-01 12:00:02'),
        'expiration_at_ms' => revenueCatMs('2026-12-01 11:00:00'),
    ]))->assertOk();

    expect(plusOnMe($this->viewer))->toBe([
        'has_plus' => true,
        'plus_expires_at' => '2026-12-15T12:00:00.000000Z',
        'plus_will_renew' => true,
    ]);
});

/**
 * A TRANSFER event, shaped like RevenueCat's sample: it names the app users on
 * each side and carries no expiry.
 *
 * @param  list<string>  $from
 * @param  list<string>  $to
 * @return array<string, mixed>
 */
function revenueCatTransfer(array $from, array $to): array
{
    return [
        'app_id' => 'app1a2b3c4d5',
        'event_timestamp_ms' => revenueCatMs('2026-12-01 12:00:04'),
        'id' => (string) Str::uuid(),
        'store' => 'APP_STORE',
        'transferred_from' => $from,
        'transferred_to' => $to,
        'type' => 'TRANSFER',
        'environment' => 'PRODUCTION',
    ];
}

it('moves Plus to the Viewer RevenueCat transferred the purchase to, asking RevenueCat for both', function () {
    // The Viewer bought Plus on their old phone, then restored on a new one, which is a new Viewer.
    $this->viewer->forceFill(['plus_expires_at' => '2026-12-08 12:00:00', 'plus_will_renew' => true])->save();
    $newPhone = Viewer::factory()->create();
    revenueCat()->givePlus($newPhone->id, expiresAt: now()->addWeek());

    deliverRevenueCatEvent(revenueCatTransfer(from: [PLUS_VIEWER_ID], to: [$newPhone->id]))->assertOk();

    expect(plusOnMe($newPhone))->toBe([
        'has_plus' => true,
        'plus_expires_at' => '2026-12-08T12:00:05.000000Z',
        'plus_will_renew' => true,
    ])
        ->and(plusOnMe($this->viewer)['has_plus'])->toBeFalse()
        ->and(revenueCat()->lookups())->toEqualCanonicalizing([PLUS_VIEWER_ID, $newPhone->id]);
});

it('handles a transfer RevenueCat delivers twice only once', function () {
    $newPhone = Viewer::factory()->create();
    $transfer = revenueCatTransfer(from: [PLUS_VIEWER_ID], to: [$newPhone->id]);

    deliverRevenueCatEvent($transfer)->assertOk();
    deliverRevenueCatEvent($transfer)->assertOk();

    expect(revenueCat()->lookups())->toHaveCount(2);
});

it('asks RevenueCat to retry a transfer while its API can’t be reached, and handles the retry afresh', function () {
    $newPhone = Viewer::factory()->create();
    revenueCat()->givePlus($newPhone->id, expiresAt: now()->addWeek());
    revenueCat()->goDown();
    $transfer = revenueCatTransfer(from: [PLUS_VIEWER_ID], to: [$newPhone->id]);

    deliverRevenueCatEvent($transfer)->assertServiceUnavailable();

    revenueCat()->comeBackUp();
    deliverRevenueCatEvent($transfer)->assertOk();
    expect(plusOnMe($newPhone)['has_plus'])->toBeTrue();
});

it('doesn’t undo a refresh with an event from before it', function () {
    revenueCat()->givePlus(PLUS_VIEWER_ID, expiresAt: now()->addWeek(), willRenew: true);
    $this->travelTo('2026-12-01 12:00:10');
    actingAsViewer($this->viewer);
    $this->postJson('/api/v1/me/plus/refresh')->assertOk();

    deliverRevenueCatEvent(revenueCatEvent('CANCELLATION', overrides: [
        'event_timestamp_ms' => revenueCatMs('2026-12-01 12:00:09'),
    ]))->assertOk();

    expect(plusOnMe($this->viewer)['plus_will_renew'])->toBeTrue();
});

it('leaves Plus alone for a product that doesn’t grant the plus entitlement', function (?array $entitlementIds) {
    deliverRevenueCatEvent(revenueCatEvent('INITIAL_PURCHASE', overrides: ['entitlement_ids' => $entitlementIds]))
        ->assertOk();

    // The sale still shows in the revenue report.
    expect(plusOnMe($this->viewer)['has_plus'])->toBeFalse()
        ->and(seriesRevenueOn('2026-12-01'))->toBe([['No Series recorded', '—', '—', '1', '$8.99', '—']]);
})->with([
    'another entitlement' => [['vip']],
    'no entitlement at all' => [null],
]);

it('unlocks Locked episodes as soon as the purchase is reported, and locks them again at expiry', function () {
    $episode = Episode::factory()->for(Series::factory()->live()->state(['free_episode_count' => 7]))
        ->watchable()
        ->create(['number' => 8]);
    actingAsViewer($this->viewer);
    $this->postJson("/api/v1/episodes/{$episode->id}/playback")->assertPaymentRequired();

    deliverRevenueCatEvent(revenueCatEvent('INITIAL_PURCHASE'))->assertOk();

    actingAsViewer($this->viewer->fresh());
    $this->postJson("/api/v1/episodes/{$episode->id}/playback")->assertOk();

    $this->travelTo('2026-12-08 12:00:01');
    deliverRevenueCatEvent(revenueCatEvent('EXPIRATION', overrides: [
        'event_timestamp_ms' => revenueCatMs('2026-12-08 12:00:01'),
        'expiration_at_ms' => revenueCatMs('2026-12-08 12:00:00'),
    ]))->assertOk();

    actingAsViewer($this->viewer->fresh());
    $this->postJson("/api/v1/episodes/{$episode->id}/playback")->assertPaymentRequired();
});

/**
 * The Viewer the fixture events are about signs in with Apple as an identity
 * another Viewer is already linked to, so it merges into that one. Returns
 * the Viewer that survives.
 */
function mergePlusViewerBySigningIn(): Viewer
{
    $survivor = Viewer::factory()->signedInWithApple()->create();
    actingAsViewer(Viewer::query()->findOrFail(PLUS_VIEWER_ID));

    test()->postJson('/api/v1/auth/apple', ['identity_token' => appleId()->tokenFor($survivor->apple_sub)])
        ->assertOk()
        ->assertJsonPath('viewer.id', $survivor->id);

    return $survivor;
}

it('lets a refund or an expiry under an id Sign in with Apple merged end the Plus it gave the surviving Viewer', function (string $type, array $fields) {
    // The anonymous phone bought Plus, then signed in as someone who already uses Headcanon.
    revenueCat()->givePlus(PLUS_VIEWER_ID, expiresAt: now()->addWeek());
    deliverRevenueCatEvent(revenueCatEvent('INITIAL_PURCHASE'))->assertOk();
    $survivor = mergePlusViewerBySigningIn();
    expect(plusOnMe($survivor)['has_plus'])->toBeTrue();

    // RevenueCat still knows the purchase by the merged id, and now says it ended.
    $this->travelTo('2026-12-02 09:00:00');
    revenueCat()->givePlus(PLUS_VIEWER_ID, expiresAt: now()->subMinute(), willRenew: false);
    deliverRevenueCatEvent(revenueCatEvent($type, overrides: [
        ...$fields,
        'event_timestamp_ms' => revenueCatMs('2026-12-02 09:00:00'),
        'expiration_at_ms' => revenueCatMs('2026-12-02 08:59:00'),
    ]))->assertOk();

    expect(plusOnMe($survivor))->toBe([
        'has_plus' => false,
        'plus_expires_at' => '2026-12-02T08:59:00.000000Z',
        'plus_will_renew' => false,
    ]);
})->with([
    'a refund' => ['CANCELLATION', ['cancel_reason' => 'CUSTOMER_SUPPORT', 'price' => -8.99]],
    'an expiry' => ['EXPIRATION', ['expiration_reason' => 'UNSUBSCRIBE', 'price' => 0]],
]);

it('follows a chain of merges to the Viewer that survives', function () {
    revenueCat()->givePlus(PLUS_VIEWER_ID, expiresAt: now()->addWeek());
    $middle = mergePlusViewerBySigningIn();
    // The Viewer it merged into has since merged into another. The app can't
    // do that today (only signed-in Viewers are merged into, and they stay
    // signed in), so the second merge is set up by hand.
    $survivor = Viewer::factory()->create();
    $middle->forceFill(['merged_into_id' => $survivor->id, 'install_id' => "merged:{$middle->id}"])->save();
    $middle->delete();

    deliverRevenueCatEvent(revenueCatEvent('RENEWAL', overrides: ['expiration_at_ms' => revenueCatMs('2026-12-08 12:00:00')]))
        ->assertOk();

    expect(plusOnMe($survivor)['has_plus'])->toBeTrue();
});

it('keeps the surviving Viewer’s own longer Plus when a merged id’s Plus ends', function () {
    revenueCat()->givePlus(PLUS_VIEWER_ID, expiresAt: now()->addWeek());
    deliverRevenueCatEvent(revenueCatEvent('INITIAL_PURCHASE'))->assertOk();
    $survivor = mergePlusViewerBySigningIn();
    // The person also subscribed, for longer, as the Viewer that survived.
    revenueCat()->givePlus($survivor->id, expiresAt: now()->addWeeks(2));

    $this->travelTo('2026-12-02 09:00:00');
    revenueCat()->givePlus(PLUS_VIEWER_ID, expiresAt: now()->subMinute(), willRenew: false);
    deliverRevenueCatEvent(revenueCatEvent('EXPIRATION', overrides: [
        'event_timestamp_ms' => revenueCatMs('2026-12-02 09:00:00'),
        'expiration_at_ms' => revenueCatMs('2026-12-02 08:59:00'),
    ]))->assertOk();

    expect(plusOnMe($survivor))->toBe([
        'has_plus' => true,
        'plus_expires_at' => '2026-12-15T12:00:05.000000Z',
        'plus_will_renew' => true,
    ]);
});

it('asks RevenueCat to retry an event about a merged Viewer while its API can’t be reached', function () {
    revenueCat()->givePlus(PLUS_VIEWER_ID, expiresAt: now()->addWeek());
    $survivor = mergePlusViewerBySigningIn();
    $renewal = revenueCatEvent('RENEWAL', overrides: ['expiration_at_ms' => revenueCatMs('2026-12-08 12:00:00')]);
    revenueCat()->goDown();

    deliverRevenueCatEvent($renewal)->assertServiceUnavailable();

    revenueCat()->comeBackUp();
    deliverRevenueCatEvent($renewal)->assertOk();
    expect(plusOnMe($survivor)['has_plus'])->toBeTrue();
});

it('leaves RevenueCat’s test events out of the revenue report', function () {
    deliverRevenueCatEvent(revenueCatEvent('TEST', 'a-test-user'))->assertOk();

    expect(seriesRevenueOn('2026-12-01'))->toBe([]);
});
