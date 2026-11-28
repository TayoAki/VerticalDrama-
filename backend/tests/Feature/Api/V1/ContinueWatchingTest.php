<?php

declare(strict_types=1);

use App\Models\Episode;
use App\Models\Series;
use App\Models\Viewer;

/*
 * GET /continue-watching and DELETE /continue-watching/{series_id}: the Live
 * Series a Viewer has started and not finished, most recently watched first,
 * each at its Resume point. Removing one hides it, without touching progress,
 * until the Viewer watches it again.
 */

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00:00');
});

/**
 * A Live Series with Episodes 1..$count (1–7 free), all dropped and watchable.
 *
 * @param  array<string, mixed>  $attributes
 */
function startableSeries(int $count, array $attributes = []): Series
{
    $series = Series::factory()->live()->create(['free_episode_count' => 7, ...$attributes]);
    Episode::factory()->for($series)->watchable()->count($count)
        ->sequence(fn ($sequence) => ['number' => $sequence->index + 1, 'title' => 'Episode '.($sequence->index + 1)])
        ->create();

    return $series;
}

function numberedEpisode(Series $series, int $number): Episode
{
    return $series->episodes()->where('number', $number)->firstOrFail();
}

/**
 * Reports progress the way the app does, a minute after the previous report.
 */
function watchUpTo(Episode $episode, int $positionSeconds, bool $completed = false): void
{
    test()->travel(1)->minute();
    test()->putJson("/api/v1/episodes/{$episode->id}/progress", [
        'position_seconds' => $positionSeconds,
        'completed' => $completed,
    ])->assertNoContent();
}

/**
 * Each Continue watching item as "{series slug} EP {number} @ {position}".
 *
 * @return list<string>
 */
function continueWatching(): array
{
    return array_map(
        fn (array $item) => "{$item['series']['slug']} EP {$item['episode']['number']} @ {$item['position_seconds']}",
        test()->getJson('/api/v1/continue-watching')->assertOk()->json('items'),
    );
}

it('lists a started Series at the Episode and position the Viewer stopped at', function () {
    $series = startableSeries(5, [
        'slug' => 'miss-malfoid',
        'title' => 'Miss Malfoid',
        'world' => 'Harry Potter',
        'trope' => 'enemies_to_lovers',
        'drops_at' => '2026-11-01 17:00:00',
    ]);
    actingAsViewer();
    watchUpTo(numberedEpisode($series, 1), 58, completed: true);
    watchUpTo(numberedEpisode($series, 2), 21);

    $this->getJson('/api/v1/continue-watching')->assertOk()->assertExactJson(['items' => [[
        'series' => [
            'id' => $series->id,
            'slug' => 'miss-malfoid',
            'title' => 'Miss Malfoid',
            'world' => 'Harry Potter',
            'trope' => 'enemies_to_lovers',
            'trope_label' => 'Enemies to lovers',
            'status' => 'live',
            'drops_at' => '2026-11-01T17:00:00.000000Z',
            'poster_url' => null,
            'episode_count' => 5,
            'free_episode_count' => 7,
            'saved' => false,
            'reminded' => false,
        ],
        'episode' => [
            'id' => numberedEpisode($series, 2)->id,
            'number' => 2,
            'title' => 'Episode 2',
            'access' => 'granted',
            'progress_seconds' => 21,
            'completed' => false,
            'frame_url' => null,
        ],
        'position_seconds' => 21,
    ]]]);
});

it('resumes at the start of the next Episode once the last one watched was completed', function () {
    $series = startableSeries(5, ['slug' => 'miss-malfoid']);
    actingAsViewer();
    watchUpTo(numberedEpisode($series, 1), 58, completed: true);
    watchUpTo(numberedEpisode($series, 2), 57, completed: true);

    expect(continueWatching())->toBe(['miss-malfoid EP 3 @ 0']);
});

it('resumes at the Paywall point once the Free episodes are done', function () {
    $series = startableSeries(10, ['slug' => 'miss-malfoid']);
    actingAsViewer();
    watchUpTo(numberedEpisode($series, 7), 58, completed: true);

    $items = $this->getJson('/api/v1/continue-watching')->assertOk()->json('items');

    expect($items[0]['episode'])->toMatchArray(['number' => 8, 'access' => 'locked']);
});

it('lists the Series watched most recently first', function () {
    $first = startableSeries(3, ['slug' => 'first']);
    $second = startableSeries(3, ['slug' => 'second']);
    $third = startableSeries(3, ['slug' => 'third']);
    actingAsViewer();
    watchUpTo(numberedEpisode($second, 1), 10);
    watchUpTo(numberedEpisode($first, 2), 20);
    watchUpTo(numberedEpisode($third, 1), 30);
    watchUpTo(numberedEpisode($second, 2), 40);

    expect(continueWatching())->toBe(['second EP 2 @ 40', 'third EP 1 @ 30', 'first EP 2 @ 20']);
});

it('leaves out a Series the Viewer has finished, until a new Episode drops', function () {
    $series = startableSeries(2, ['slug' => 'miss-malfoid']);
    actingAsViewer();
    watchUpTo(numberedEpisode($series, 1), 58, completed: true);
    watchUpTo(numberedEpisode($series, 2), 58, completed: true);
    Episode::factory()->for($series)->watchable()->create(['number' => 3, 'drops_at' => '2026-12-02 17:00:00']);

    expect(continueWatching())->toBe([]);

    $this->travelTo('2026-12-02 17:00:00');
    expect(continueWatching())->toBe(['miss-malfoid EP 3 @ 0']);
});

it('leaves out Series the Viewer hasn’t started, and those no longer Live', function () {
    startableSeries(3, ['slug' => 'not-started']);
    $paused = startableSeries(3, ['slug' => 'paused']);
    $watching = startableSeries(3, ['slug' => 'watching']);
    actingAsViewer();
    watchUpTo(numberedEpisode($paused, 1), 30);
    watchUpTo(numberedEpisode($watching, 1), 30);
    $paused->update(['status' => 'coming_soon']);

    expect(continueWatching())->toBe(['watching EP 1 @ 30']);
});

it('counts only the Viewer’s own progress', function () {
    $series = startableSeries(3);
    actingAsViewer();
    watchUpTo(numberedEpisode($series, 2), 30);

    actingAsViewer();

    expect(continueWatching())->toBe([]);
});

it('marks a Series in My List as saved', function () {
    $series = startableSeries(3);
    actingAsViewer();
    watchUpTo(numberedEpisode($series, 1), 30);
    $this->putJson("/api/v1/series/{$series->id}/save")->assertOk();

    expect($this->getJson('/api/v1/continue-watching')->assertOk()->json('items.0.series.saved'))->toBeTrue();
});

describe('removing a Series', function () {
    it('takes it out of Continue watching and leaves the others', function () {
        $kept = startableSeries(3, ['slug' => 'kept']);
        $removed = startableSeries(3, ['slug' => 'removed']);
        actingAsViewer();
        watchUpTo(numberedEpisode($kept, 1), 30);
        watchUpTo(numberedEpisode($removed, 2), 30);

        $this->deleteJson("/api/v1/continue-watching/{$removed->id}")->assertNoContent();

        expect(continueWatching())->toBe(['kept EP 1 @ 30']);
    });

    it('keeps the Viewer’s progress, so the feed still opens at the Resume point', function () {
        $series = startableSeries(5);
        actingAsViewer();
        watchUpTo(numberedEpisode($series, 3), 21);

        $this->deleteJson("/api/v1/continue-watching/{$series->id}")->assertNoContent();

        $items = $this->getJson('/api/v1/feed')->assertOk()->json('items');
        expect($items[0]['episode'])->toMatchArray(['number' => 3, 'progress_seconds' => 21]);
    });

    it('brings it back once the Viewer watches it again', function () {
        $series = startableSeries(5, ['slug' => 'miss-malfoid']);
        actingAsViewer();
        watchUpTo(numberedEpisode($series, 3), 21);
        $this->travel(1)->minute();
        $this->deleteJson("/api/v1/continue-watching/{$series->id}")->assertNoContent();
        expect(continueWatching())->toBe([]);

        watchUpTo(numberedEpisode($series, 3), 26);

        expect(continueWatching())->toBe(['miss-malfoid EP 3 @ 26']);
    });

    it('is idempotent, and fine for a Series the Viewer never started', function () {
        $series = startableSeries(3);
        actingAsViewer();

        $this->deleteJson("/api/v1/continue-watching/{$series->id}")->assertNoContent();
        $this->deleteJson("/api/v1/continue-watching/{$series->id}")->assertNoContent();

        expect(continueWatching())->toBe([]);
    });

    it('hides it for that Viewer only', function () {
        $series = startableSeries(3, ['slug' => 'miss-malfoid']);
        $other = actingAsViewer(Viewer::factory()->create());
        watchUpTo(numberedEpisode($series, 1), 30);
        actingAsViewer();
        watchUpTo(numberedEpisode($series, 2), 30);
        $this->travel(1)->minute();
        $this->deleteJson("/api/v1/continue-watching/{$series->id}")->assertNoContent();

        actingAsViewer($other);

        expect(continueWatching())->toBe(['miss-malfoid EP 1 @ 30']);
    });

    it('answers 404 for a Series that doesn’t exist', function () {
        actingAsViewer();

        $this->deleteJson('/api/v1/continue-watching/999')->assertNotFound();
    });
});

it('requires a Viewer token', function () {
    $series = startableSeries(1);

    $this->getJson('/api/v1/continue-watching')->assertUnauthorized();
    $this->deleteJson("/api/v1/continue-watching/{$series->id}")->assertUnauthorized();
});
