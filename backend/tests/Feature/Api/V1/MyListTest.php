<?php

declare(strict_types=1);

use App\Models\Episode;
use App\Models\Series;
use App\Models\Viewer;

/*
 * PUT|DELETE /series/{id}/save and GET /my-list: the Series a Viewer has
 * saved, most recently saved first. Every SeriesCard says whether it's saved.
 */

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00:00');
});

/**
 * @param  array<string, mixed>  $attributes
 */
function seriesToSave(array $attributes = []): Series
{
    $series = Series::factory()->live()->create($attributes);
    Episode::factory()->for($series)->watchable()->count(3)
        ->sequence(fn ($sequence) => ['number' => $sequence->index + 1])
        ->create();

    return $series;
}

/**
 * The slugs in the signed-in Viewer's My List, in order.
 *
 * @return list<string>
 */
function myListSlugs(): array
{
    return array_column(test()->getJson('/api/v1/my-list')->assertOk()->json('series'), 'slug');
}

it('puts a saved Series in My List', function () {
    $series = seriesToSave([
        'slug' => 'miss-malfoid',
        'title' => 'Miss Malfoid',
        'world' => 'Harry Potter',
        'trope' => 'enemies_to_lovers',
        'drops_at' => '2026-11-01 17:00:00',
    ]);
    actingAsViewer();

    $this->putJson("/api/v1/series/{$series->id}/save")
        ->assertOk()
        ->assertExactJson(['saved' => true]);

    $this->getJson('/api/v1/my-list')->assertOk()->assertExactJson(['series' => [[
        'id' => $series->id,
        'slug' => 'miss-malfoid',
        'title' => 'Miss Malfoid',
        'world' => 'Harry Potter',
        'trope' => 'enemies_to_lovers',
        'trope_label' => 'Enemies to lovers',
        'status' => 'live',
        'drops_at' => '2026-11-01T17:00:00.000000Z',
        'poster_url' => null,
        'episode_count' => 3,
        'free_episode_count' => 7,
        'saved' => true,
        'reminded' => false,
    ]]]);
});

it('lists the most recently saved Series first', function () {
    $first = seriesToSave(['slug' => 'first']);
    $second = seriesToSave(['slug' => 'second']);
    $third = seriesToSave(['slug' => 'third']);
    actingAsViewer();

    foreach ([$second, $first, $third] as $series) {
        $this->travel(1)->minute();
        $this->putJson("/api/v1/series/{$series->id}/save")->assertOk();
    }

    expect(myListSlugs())->toBe(['third', 'first', 'second']);
});

it('takes a Series out of My List', function () {
    $kept = seriesToSave(['slug' => 'kept']);
    $removed = seriesToSave(['slug' => 'removed']);
    actingAsViewer();
    $this->putJson("/api/v1/series/{$kept->id}/save")->assertOk();
    $this->putJson("/api/v1/series/{$removed->id}/save")->assertOk();

    $this->deleteJson("/api/v1/series/{$removed->id}/save")
        ->assertOk()
        ->assertExactJson(['saved' => false]);

    expect(myListSlugs())->toBe(['kept']);
});

it('keeps one entry per Series however often it is saved or removed', function () {
    $series = seriesToSave(['slug' => 'miss-malfoid']);
    actingAsViewer();

    $this->putJson("/api/v1/series/{$series->id}/save")->assertOk();
    $this->putJson("/api/v1/series/{$series->id}/save")->assertOk()->assertExactJson(['saved' => true]);
    expect(myListSlugs())->toBe(['miss-malfoid']);

    $this->deleteJson("/api/v1/series/{$series->id}/save")->assertOk();
    $this->deleteJson("/api/v1/series/{$series->id}/save")->assertOk()->assertExactJson(['saved' => false]);
    expect(myListSlugs())->toBe([]);
});

it('keeps each Viewer’s My List to themselves', function () {
    $series = seriesToSave(['slug' => 'miss-malfoid']);
    actingAsViewer(Viewer::factory()->create());
    $this->putJson("/api/v1/series/{$series->id}/save")->assertOk();

    actingAsViewer();

    expect(myListSlugs())->toBe([])
        ->and($this->getJson('/api/v1/series/miss-malfoid')->assertOk()->json('series.saved'))->toBeFalse()
        ->and($this->getJson('/api/v1/feed')->assertOk()->json('items.0.series.saved'))->toBeFalse();
});

it('saves a Coming soon Series too', function () {
    $series = Series::factory()->comingSoon()->create(['slug' => 'supernatural']);
    actingAsViewer();

    $this->putJson("/api/v1/series/{$series->id}/save")->assertOk()->assertExactJson(['saved' => true]);

    expect(myListSlugs())->toBe(['supernatural']);
});

it('marks a saved Series as saved on Discover, its Series page and in the feed', function () {
    $saved = seriesToSave(['slug' => 'saved', 'sort_order' => 1, 'trope' => 'found_family']);
    $other = seriesToSave(['slug' => 'other', 'sort_order' => 2, 'trope' => 'found_family']);
    actingAsViewer();
    $this->putJson("/api/v1/series/{$saved->id}/save")->assertOk();

    $discover = $this->getJson('/api/v1/discover')->assertOk()->json('sections.0.series');
    expect(array_column($discover, 'saved', 'slug'))->toBe(['saved' => true, 'other' => false])
        ->and($this->getJson('/api/v1/series/saved')->assertOk()->json('series.saved'))->toBeTrue()
        ->and($this->getJson('/api/v1/series/other')->assertOk()->json('series.saved'))->toBeFalse();

    $feed = $this->getJson('/api/v1/feed')->assertOk()->json('items');
    expect(array_unique(array_column(array_column($feed, 'series'), 'saved')))->toBe([true]);

    $this->deleteJson("/api/v1/series/{$saved->id}/save")->assertOk();
    expect($this->getJson('/api/v1/feed')->assertOk()->json('items.0.series.saved'))->toBeFalse();
});

it('answers 404 for a Series that doesn’t exist', function () {
    actingAsViewer();

    $this->putJson('/api/v1/series/999/save')->assertNotFound();
    $this->deleteJson('/api/v1/series/999/save')->assertNotFound();
});

it('requires a Viewer token', function () {
    $series = seriesToSave();

    $this->putJson("/api/v1/series/{$series->id}/save")->assertUnauthorized();
    $this->deleteJson("/api/v1/series/{$series->id}/save")->assertUnauthorized();
    $this->getJson('/api/v1/my-list')->assertUnauthorized();
});
