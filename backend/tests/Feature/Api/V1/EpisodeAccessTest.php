<?php

declare(strict_types=1);

use App\Domain\Catalogue\CutKind;
use App\Domain\Catalogue\CutStatus;
use App\Models\Episode;
use App\Models\Series;
use App\Models\Viewer;

/*
 * Episode access, as the Series page's Episode list reports it. Every other
 * caller (playback, the feed, Ballots, the web landing page) asks the same rule.
 * An Episode before its Drop is invisible: lists leave it out, and asking for
 * it directly finds it unavailable (see PlaybackTest).
 */

/**
 * The `access` of each Episode on the Series page, keyed by Episode number.
 *
 * @return array<int, string>
 */
function accessOnSeriesPage(string $slug): array
{
    $episodes = test()->getJson("/api/v1/series/{$slug}")->assertOk()->json('episodes');

    return array_column($episodes, 'access', 'number');
}

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00:00');
});

it('grants Free episodes and locks the rest for a Viewer without Plus', function () {
    $series = Series::factory()->live()->create(['slug' => 'miss-malfoid', 'free_episode_count' => 7]);
    foreach ([1, 7, 8, 20] as $number) {
        Episode::factory()->for($series)->watchable()->create(['number' => $number]);
    }
    actingAsViewer();

    expect(accessOnSeriesPage('miss-malfoid'))->toBe([1 => 'granted', 7 => 'granted', 8 => 'locked', 20 => 'locked']);
});

it('puts the Paywall point after the Series’ own Free episode count', function () {
    $series = Series::factory()->live()->create(['slug' => 'miss-malfoid', 'free_episode_count' => 3]);
    foreach ([3, 4] as $number) {
        Episode::factory()->for($series)->watchable()->create(['number' => $number]);
    }
    actingAsViewer();

    expect(accessOnSeriesPage('miss-malfoid'))->toBe([3 => 'granted', 4 => 'locked']);
});

it('grants Locked episodes to a Viewer with Plus', function () {
    $series = Series::factory()->live()->create(['slug' => 'miss-malfoid', 'free_episode_count' => 7]);
    foreach ([7, 8] as $number) {
        Episode::factory()->for($series)->watchable()->create(['number' => $number]);
    }
    actingAsViewer(Viewer::factory()->plusUntil(now()->addWeek())->create());

    expect(accessOnSeriesPage('miss-malfoid'))->toBe([7 => 'granted', 8 => 'granted']);
});

it('keeps an Episode off the Series page until its Drop, even with Plus', function () {
    $series = Series::factory()->live()->create(['slug' => 'miss-malfoid']);
    Episode::factory()->for($series)->watchable()->create(['number' => 1, 'drops_at' => '2026-11-30 17:00:00']);
    Episode::factory()->for($series)->watchable()->create(['number' => 9, 'drops_at' => '2026-12-02 17:00:00']);
    actingAsViewer(Viewer::factory()->plusUntil(now()->addMonth())->create());

    expect(accessOnSeriesPage('miss-malfoid'))->toBe([1 => 'granted'])
        ->and($this->getJson('/api/v1/series/miss-malfoid')->json('series.episode_count'))->toBe(1);

    $this->travelTo('2026-12-02 17:00:00');

    expect(accessOnSeriesPage('miss-malfoid'))->toBe([1 => 'granted', 9 => 'granted'])
        ->and($this->getJson('/api/v1/series/miss-malfoid')->json('series.episode_count'))->toBe(2);
});

it('makes every Episode of a Coming soon Series unavailable', function () {
    $series = Series::factory()->comingSoon()->create(['slug' => 'family-business']);
    Episode::factory()->for($series)->watchable()->create(['number' => 1]);
    actingAsViewer(Viewer::factory()->plusUntil(now()->addWeek())->create());

    expect(accessOnSeriesPage('family-business'))->toBe([1 => 'unavailable']);
});

it('makes a taken-down Episode unavailable, even with Plus', function () {
    $series = Series::factory()->live()->create(['slug' => 'miss-malfoid']);
    Episode::factory()->for($series)->watchable()->create(['number' => 1, 'taken_down_at' => now()->subHour()]);
    Episode::factory()->for($series)->watchable()->create(['number' => 2]);
    actingAsViewer(Viewer::factory()->plusUntil(now()->addWeek())->create());

    expect(accessOnSeriesPage('miss-malfoid'))->toBe([1 => 'unavailable', 2 => 'granted']);
});

it('makes an Episode unavailable until one of its Cuts is ready', function () {
    $series = Series::factory()->live()->create(['slug' => 'miss-malfoid']);
    Episode::factory()->for($series)->create(['number' => 1]);
    Episode::factory()->for($series)
        ->withCut(CutKind::Anime, CutStatus::Processing)
        ->withCut(CutKind::Real, CutStatus::Failed)
        ->create(['number' => 2]);
    Episode::factory()->for($series)
        ->withCut(CutKind::Anime, CutStatus::Failed)
        ->withCut(CutKind::Real, CutStatus::Ready)
        ->create(['number' => 3]);
    actingAsViewer();

    expect(accessOnSeriesPage('miss-malfoid'))->toBe([1 => 'unavailable', 2 => 'unavailable', 3 => 'granted']);
});
