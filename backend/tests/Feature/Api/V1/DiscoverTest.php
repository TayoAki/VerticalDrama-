<?php

declare(strict_types=1);

use App\Models\Episode;
use App\Models\Series;

it('groups Series by Trope, listing only Tropes that have a Series', function () {
    Series::factory()->live()->create(['title' => 'Miss Malfoid', 'trope' => 'enemies_to_lovers']);
    Series::factory()->comingSoon()->create(['title' => 'The Witch of Latveria', 'trope' => 'crossover_what_if']);
    Series::factory()->comingSoon()->create(['title' => 'Family Business', 'trope' => 'found_family']);
    actingAsViewer();

    $sections = $this->getJson('/api/v1/discover')->assertOk()->json('sections');

    expect(array_map(fn (array $section) => [$section['trope'], $section['label'], array_column($section['series'], 'title')], $sections))
        ->toBe([
            ['enemies_to_lovers', 'Enemies to lovers', ['Miss Malfoid']],
            ['found_family', 'Found family', ['Family Business']],
            ['crossover_what_if', 'Crossover what-if', ['The Witch of Latveria']],
        ]);
});

it('lists Live Series before Coming soon ones, then by sort order', function () {
    Series::factory()->comingSoon()->create(['title' => 'Soon, first in order', 'trope' => 'love_triangle', 'sort_order' => 1]);
    Series::factory()->live()->create(['title' => 'Live, second in order', 'trope' => 'love_triangle', 'sort_order' => 2]);
    Series::factory()->live()->create(['title' => 'Live, first in order', 'trope' => 'love_triangle', 'sort_order' => 1]);
    Series::factory()->comingSoon()->create(['title' => 'Soon, second in order', 'trope' => 'love_triangle', 'sort_order' => 2]);
    actingAsViewer();

    $this->getJson('/api/v1/discover')
        ->assertJsonPath('sections.0.series.*.title', [
            'Live, first in order',
            'Live, second in order',
            'Soon, first in order',
            'Soon, second in order',
        ]);
});

it('shows each card’s status, Drop date and Episode count', function () {
    $this->travelTo('2026-12-01 12:00:00');
    $live = Series::factory()->live()->create(['trope' => 'enemies_to_lovers', 'free_episode_count' => 7]);
    Episode::factory()->for($live)->count(3)->sequence(['number' => 1], ['number' => 2], ['number' => 3])->create();
    $soon = Series::factory()->comingSoon()->create([
        'slug' => 'family-business',
        'title' => 'Family Business',
        'world' => 'Supernatural',
        'trope' => 'found_family',
        'drops_at' => '2027-01-15 17:00:00',
    ]);
    actingAsViewer();

    $response = $this->getJson('/api/v1/discover');

    $response->assertJsonPath('sections.0.series.0.status', 'live')
        ->assertJsonPath('sections.0.series.0.episode_count', 3);
    expect($response->json('sections.1.series.0'))->toBe([
        'id' => $soon->id,
        'slug' => 'family-business',
        'title' => 'Family Business',
        'world' => 'Supernatural',
        'trope' => 'found_family',
        'trope_label' => 'Found family',
        'status' => 'coming_soon',
        'drops_at' => '2027-01-15T17:00:00.000000Z',
        'poster_url' => null,
        'episode_count' => 0,
        'free_episode_count' => 7,
        'saved' => false,
        'reminded' => false,
    ]);
});

it('counts only the Episodes that have dropped', function () {
    $this->travelTo('2026-12-01 12:00:00');
    $series = Series::factory()->live()->create();
    Episode::factory()->for($series)->create(['number' => 1, 'drops_at' => '2026-11-30 17:00:00']);
    Episode::factory()->for($series)->create(['number' => 2, 'drops_at' => '2026-12-01 12:00:00']);
    Episode::factory()->for($series)->create(['number' => 3, 'drops_at' => '2026-12-02 17:00:00']);
    actingAsViewer();

    $this->getJson('/api/v1/discover')->assertJsonPath('sections.0.series.0.episode_count', 2);
});

it('is empty before Staff publish anything', function () {
    actingAsViewer();

    $this->getJson('/api/v1/discover')->assertExactJson(['sections' => []]);
});

it('requires a Viewer token', function () {
    $this->getJson('/api/v1/discover')->assertUnauthorized();
});
