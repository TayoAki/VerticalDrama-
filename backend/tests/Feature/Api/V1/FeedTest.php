<?php

declare(strict_types=1);

use App\Models\Episode;
use App\Models\Series;

/*
 * GET /feed: the For You feed. Episodes of the Viewer's current Series in
 * number order, from the Resume point (or `from_episode`), Locked ones
 * included and flagged, up to 20.
 */

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00:00');
});

/**
 * A Live Series with Episodes 1..$count, all dropped and watchable.
 *
 * @param  array<string, mixed>  $attributes
 */
function liveSeriesWithEpisodes(int $count, array $attributes = []): Series
{
    $series = Series::factory()->live()->create($attributes);
    Episode::factory()->for($series)->watchable()->count($count)
        ->sequence(fn ($sequence) => ['number' => $sequence->index + 1, 'title' => 'Episode '.($sequence->index + 1)])
        ->create();

    return $series;
}

function episodeOf(Series $series, int $number): Episode
{
    return $series->episodes()->where('number', $number)->firstOrFail();
}

/**
 * The Episode numbers the feed lists, in order.
 *
 * @return list<int>
 */
function feedNumbers(string $query = ''): array
{
    return array_column(array_column(test()->getJson("/api/v1/feed{$query}")->assertOk()->json('items'), 'episode'), 'number');
}

it('opens a new Viewer on episode 1 of the first Live Series', function () {
    liveSeriesWithEpisodes(3, ['sort_order' => 2]);
    $first = liveSeriesWithEpisodes(3, [
        'slug' => 'miss-malfoid',
        'title' => 'Miss Malfoid',
        'world' => 'Harry Potter',
        'trope' => 'enemies_to_lovers',
        'sort_order' => 1,
        'poster_path' => 'posters/miss-malfoid.jpg',
        'drops_at' => '2026-11-01 17:00:00',
    ]);
    Series::factory()->comingSoon()->create(['sort_order' => 0]);
    actingAsViewer();

    $items = $this->getJson('/api/v1/feed')->assertOk()->json('items');

    expect(array_column(array_column($items, 'episode'), 'number'))->toBe([1, 2, 3])
        ->and($items[0])->toBe([
            'episode' => [
                'id' => episodeOf($first, 1)->id,
                'number' => 1,
                'title' => 'Episode 1',
                'access' => 'granted',
                'progress_seconds' => 0,
                'completed' => false,
                'frame_url' => null,
            ],
            'series' => [
                'id' => $first->id,
                'slug' => 'miss-malfoid',
                'title' => 'Miss Malfoid',
                'world' => 'Harry Potter',
                'trope' => 'enemies_to_lovers',
                'trope_label' => 'Enemies to lovers',
                'status' => 'live',
                'drops_at' => '2026-11-01T17:00:00.000000Z',
                'poster_url' => 'http://localhost/storage/posters/miss-malfoid.jpg',
                'episode_count' => 3,
                'free_episode_count' => 7,
                'saved' => false,
                'reminded' => false,
            ],
            'episode_count' => 3,
            'like_count' => 0,
            'liked' => false,
            'share_url' => 'http://localhost/s/miss-malfoid/e/1',
            'poster_url' => 'http://localhost/storage/posters/miss-malfoid.jpg',
            'has_vote' => false,
            'voted_for_this' => false,
        ]);
});

it('includes Locked episodes, flagged, up to 20 at a time', function () {
    liveSeriesWithEpisodes(25, ['free_episode_count' => 7]);
    actingAsViewer();

    $episodes = array_column($this->getJson('/api/v1/feed')->assertOk()->json('items'), 'episode');

    expect(array_column($episodes, 'access', 'number'))->toBe(array_fill(1, 7, 'granted') + array_fill(8, 13, 'locked'));
});

it('gives a Locked item the frame its paywall blurs, and a Free one none', function () {
    $series = liveSeriesWithEpisodes(8, ['free_episode_count' => 7]);
    $guid = episodeOf($series, 8)->cuts()->value('bunny_video_id');
    actingAsViewer();

    $items = $this->getJson('/api/v1/feed?from_episode='.episodeOf($series, 7)->id)->assertOk()->json('items');

    expect(array_column(array_column($items, 'episode'), 'frame_url', 'number'))->toBe([
        7 => null,
        8 => "https://bunny.test/{$guid}/thumbnail.jpg?expires=1796148000",
    ]);
});

it('leaves out Episodes before their Drop', function () {
    $series = liveSeriesWithEpisodes(2);
    Episode::factory()->for($series)->watchable()->create(['number' => 3, 'drops_at' => '2026-12-02 17:00:00']);
    actingAsViewer();

    $response = $this->getJson('/api/v1/feed')->assertOk();

    expect(array_column(array_column($response->json('items'), 'episode'), 'number'))->toBe([1, 2])
        ->and($response->json('items.0.episode_count'))->toBe(2);
});

it('flags an Episode nobody can play now as unavailable', function () {
    $series = liveSeriesWithEpisodes(2);
    episodeOf($series, 2)->update(['taken_down_at' => '2026-12-01 11:00:00']);
    actingAsViewer();

    $episodes = array_column($this->getJson('/api/v1/feed')->assertOk()->json('items'), 'episode');

    expect(array_column($episodes, 'access', 'number'))->toBe([1 => 'granted', 2 => 'unavailable']);
});

/**
 * Reports progress the way the app does, a minute after the previous report.
 */
function watch(Episode $episode, int $positionSeconds, bool $completed = false): void
{
    test()->travel(1)->minute();
    test()->putJson("/api/v1/episodes/{$episode->id}/progress", [
        'position_seconds' => $positionSeconds,
        'completed' => $completed,
    ])->assertNoContent();
}

it('reopens at the Resume point: the Episode the Viewer last stopped in', function () {
    $series = liveSeriesWithEpisodes(5);
    actingAsViewer();
    watch(episodeOf($series, 1), 58, completed: true);
    watch(episodeOf($series, 2), 57, completed: true);
    watch(episodeOf($series, 3), 21);

    $response = $this->getJson('/api/v1/feed')->assertOk();

    expect(array_column(array_column($response->json('items'), 'episode'), 'number'))->toBe([3, 4, 5])
        ->and($response->json('items.0.episode.progress_seconds'))->toBe(21);
});

it('reopens at the next Episode once the last one watched was completed', function () {
    $series = liveSeriesWithEpisodes(5);
    actingAsViewer();
    watch(episodeOf($series, 3), 58, completed: true);

    expect(feedNumbers())->toBe([4, 5]);
});

it('skips Episodes the Viewer already completed after the last one watched', function () {
    $series = liveSeriesWithEpisodes(5);
    actingAsViewer();
    watch(episodeOf($series, 1), 58, completed: true);
    watch(episodeOf($series, 2), 58, completed: true);
    watch(episodeOf($series, 3), 58, completed: true);
    // A rewatch of episode 1, to the end.
    watch(episodeOf($series, 1), 58, completed: true);

    expect(feedNumbers())->toBe([4, 5]);
});

it('reopens at the last Episode watched once every one is completed', function () {
    $series = liveSeriesWithEpisodes(2);
    actingAsViewer();
    watch(episodeOf($series, 1), 58, completed: true);
    watch(episodeOf($series, 2), 58, completed: true);

    expect(feedNumbers())->toBe([2]);
});

it('picks the Live Series the Viewer watched most recently', function () {
    $first = liveSeriesWithEpisodes(3, ['sort_order' => 1]);
    $second = liveSeriesWithEpisodes(3, ['sort_order' => 2]);
    actingAsViewer();
    watch(episodeOf($first, 1), 30);
    watch(episodeOf($second, 2), 12);

    $items = $this->getJson('/api/v1/feed')->assertOk()->json('items');

    expect(array_unique(array_column(array_column($items, 'series'), 'id')))->toBe([$second->id])
        ->and(array_column(array_column($items, 'episode'), 'number'))->toBe([2, 3]);
});

it('passes over a Series the Viewer watched that is no longer Live', function () {
    $first = liveSeriesWithEpisodes(3, ['sort_order' => 1]);
    $second = liveSeriesWithEpisodes(3, ['sort_order' => 2]);
    actingAsViewer();
    watch(episodeOf($first, 2), 30);
    watch(episodeOf($second, 2), 12);
    $second->update(['status' => 'coming_soon']);

    $items = $this->getJson('/api/v1/feed')->assertOk()->json('items');

    expect(array_unique(array_column(array_column($items, 'series'), 'id')))->toBe([$first->id])
        ->and(array_column(array_column($items, 'episode'), 'number'))->toBe([2, 3]);
});

it('starts at from_episode, in that Episode’s Series', function () {
    $watched = liveSeriesWithEpisodes(3, ['sort_order' => 1]);
    $other = liveSeriesWithEpisodes(5, ['sort_order' => 2]);
    actingAsViewer();
    watch(episodeOf($watched, 2), 30);

    $items = $this->getJson('/api/v1/feed?from_episode='.episodeOf($other, 3)->id)->assertOk()->json('items');

    expect(array_unique(array_column(array_column($items, 'series'), 'id')))->toBe([$other->id])
        ->and(array_column(array_column($items, 'episode'), 'number'))->toBe([3, 4, 5]);
});

it('falls back to the usual feed when from_episode names no Episode the Viewer can see', function (Closure $fromEpisode) {
    $usual = liveSeriesWithEpisodes(3, ['sort_order' => 1]);
    actingAsViewer();

    $items = $this->getJson('/api/v1/feed?from_episode='.$fromEpisode())->assertOk()->json('items');

    expect(array_unique(array_column(array_column($items, 'series'), 'id')))->toBe([$usual->id])
        ->and(array_column(array_column($items, 'episode'), 'number'))->toBe([1, 2, 3]);
})->with([
    'one before its Drop' => fn () => Episode::factory()
        ->for(liveSeriesWithEpisodes(3, ['sort_order' => 2]))
        ->watchable()
        ->create(['number' => 4, 'drops_at' => '2026-12-02 17:00:00'])->id,
    'one that doesn’t exist' => fn () => 999,
    'one of a Coming soon Series' => fn () => Episode::factory()
        ->for(Series::factory()->comingSoon()->state(['sort_order' => 2]))
        ->watchable()
        ->create(['number' => 1])->id,
]);

it('rejects a from_episode that isn’t an Episode id', function () {
    actingAsViewer();

    $this->getJson('/api/v1/feed?from_episode=latest')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('from_episode');
});

it('is empty while no Series is Live', function () {
    $series = Series::factory()->comingSoon()->create();
    Episode::factory()->for($series)->watchable()->create(['number' => 1]);
    actingAsViewer();

    $this->getJson('/api/v1/feed')->assertExactJson(['items' => []]);
});

it('requires a Viewer token', function () {
    $this->getJson('/api/v1/feed')->assertUnauthorized();
});
