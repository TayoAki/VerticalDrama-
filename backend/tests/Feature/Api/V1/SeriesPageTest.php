<?php

declare(strict_types=1);

use App\Models\Episode;
use App\Models\Series;

it('shows a Series with its synopsis and Episodes in number order', function () {
    $this->travelTo('2026-12-01 12:00:00');
    $series = Series::factory()->live()->create([
        'slug' => 'miss-malfoid',
        'title' => 'Miss Malfoid',
        'world' => 'Harry Potter',
        'trope' => 'enemies_to_lovers',
        'synopsis' => 'Accident-prone and engaged to Theo Nott, she keeps falling into Harry Potter.',
        'free_episode_count' => 7,
        'drops_at' => '2026-11-01 17:00:00',
    ]);
    Episode::factory()->for($series)->watchable()->create(['number' => 2, 'title' => 'The Shrinking Spell']);
    Episode::factory()->for($series)->watchable()->create(['number' => 1, 'title' => 'Accident #1']);
    actingAsViewer();

    $response = $this->getJson('/api/v1/series/miss-malfoid');

    $response->assertOk()
        ->assertJson([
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
                'episode_count' => 2,
                'free_episode_count' => 7,
                'saved' => false,
                'reminded' => false,
                'synopsis' => 'Accident-prone and engaged to Theo Nott, she keeps falling into Harry Potter.',
                'partner_name' => null,
            ],
        ])
        ->assertJsonPath('episodes.0.number', 1)
        ->assertJsonPath('episodes.0.title', 'Accident #1')
        ->assertJsonPath('episodes.1.number', 2)
        ->assertJsonPath('episodes.1.title', 'The Shrinking Spell');
    expect($response->json('episodes.0'))->toBe([
        'id' => $response->json('episodes.0.id'),
        'number' => 1,
        'title' => 'Accident #1',
        'access' => 'granted',
        'progress_seconds' => 0,
        'completed' => false,
    ]);
});

it('links the poster on the public disk', function () {
    Series::factory()->create(['slug' => 'miss-malfoid', 'poster_path' => 'posters/miss-malfoid.jpg']);
    actingAsViewer();

    $this->getJson('/api/v1/series/miss-malfoid')
        ->assertJsonPath('series.poster_url', 'http://localhost/storage/posters/miss-malfoid.jpg');
});

it('names the Partner that makes the Series', function () {
    Series::factory()->forPartner(['name' => 'Hogwarts After Dark'])->create(['slug' => 'miss-malfoid']);
    actingAsViewer();

    $this->getJson('/api/v1/series/miss-malfoid')
        ->assertJsonPath('series.partner_name', 'Hogwarts After Dark');
});

it('answers 404 for a slug no Series has', function () {
    actingAsViewer();

    $this->getJson('/api/v1/series/no-such-series')->assertNotFound();
});

it('requires a Viewer token', function () {
    Series::factory()->create(['slug' => 'miss-malfoid']);

    $this->getJson('/api/v1/series/miss-malfoid')->assertUnauthorized();
});
