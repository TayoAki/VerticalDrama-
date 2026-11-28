<?php

declare(strict_types=1);

use App\Models\Episode;
use App\Models\Series;
use App\Models\Viewer;

/*
 * POST /me/plus/refresh: right after a purchase or a restore, the app asks the
 * backend to pull the Viewer's Plus from RevenueCat's REST API, so episode 8
 * unlocks without waiting for the webhook (ADR 0003).
 */

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00:00');
});

it('pulls the Viewer’s Plus from RevenueCat and answers with the Viewer', function () {
    $viewer = actingAsViewer();
    revenueCat()->givePlus($viewer->id, expiresAt: now()->addWeek());

    $this->postJson('/api/v1/me/plus/refresh')
        ->assertOk()
        ->assertJson(['viewer' => [
            'id' => $viewer->id,
            'has_plus' => true,
            'plus_expires_at' => '2026-12-08T12:00:00.000000Z',
            'plus_will_renew' => true,
        ]]);

    actingAsViewer($viewer->fresh());
    $this->getJson('/api/v1/me')->assertJsonPath('viewer.has_plus', true);
    expect(revenueCat()->lookups())->toBe([$viewer->id]);
});

it('reports a subscription the Viewer has cancelled as ending, not renewing', function () {
    $viewer = actingAsViewer();
    revenueCat()->givePlus($viewer->id, expiresAt: now()->addDays(3), willRenew: false);

    $this->postJson('/api/v1/me/plus/refresh')->assertOk()->assertJson(['viewer' => [
        'has_plus' => true,
        'plus_expires_at' => '2026-12-04T12:00:00.000000Z',
        'plus_will_renew' => false,
    ]]);
});

it('takes Plus away when RevenueCat says the Viewer has none', function () {
    actingAsViewer(Viewer::factory()->plusUntil(now()->addWeek())->create());

    $this->postJson('/api/v1/me/plus/refresh')->assertOk()->assertJson(['viewer' => [
        'has_plus' => false,
        'plus_expires_at' => null,
        'plus_will_renew' => false,
    ]]);
});

it('unlocks a Locked episode straight away', function () {
    $episode = Episode::factory()
        ->for(Series::factory()->live()->state(['free_episode_count' => 7]))
        ->watchable()
        ->create(['number' => 8]);
    $viewer = actingAsViewer();
    $this->postJson("/api/v1/episodes/{$episode->id}/playback")->assertPaymentRequired();
    revenueCat()->givePlus($viewer->id, expiresAt: now()->addWeek());

    $this->postJson('/api/v1/me/plus/refresh')->assertOk();

    actingAsViewer($viewer->fresh());
    $this->postJson("/api/v1/episodes/{$episode->id}/playback")->assertOk();
});

it('leaves the Viewer as they were when RevenueCat can’t be reached', function () {
    $viewer = actingAsViewer(Viewer::factory()->plusUntil(now()->addWeek())->create());
    revenueCat()->goDown();

    $this->postJson('/api/v1/me/plus/refresh')
        ->assertServiceUnavailable()
        ->assertJsonPath('message', 'Couldn’t reach RevenueCat. Try again.');

    actingAsViewer($viewer->fresh());
    $this->getJson('/api/v1/me')->assertJsonPath('viewer.has_plus', true);
});

it('requires a Viewer token', function () {
    $this->postJson('/api/v1/me/plus/refresh')->assertUnauthorized();
});

it('lets a Viewer refresh at most 10 times a minute', function () {
    actingAsViewer();

    foreach (range(1, 10) as $_) {
        $this->postJson('/api/v1/me/plus/refresh')->assertOk();
    }

    $this->postJson('/api/v1/me/plus/refresh')->assertTooManyRequests();
});
