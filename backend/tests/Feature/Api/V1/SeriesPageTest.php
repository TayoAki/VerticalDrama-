<?php

declare(strict_types=1);

use App\Domain\Catalogue\CutKind;
use App\Domain\Catalogue\CutStatus;
use App\Models\Cut;
use App\Models\Episode;
use App\Models\Series;
use App\Models\Viewer;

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
        'frame_url' => null,
    ]);
});

it('shows a Locked episode’s frame, for the paywall to blur, and no frame for any other', function () {
    $this->travelTo('2026-12-01 12:00:00');
    $series = Series::factory()->live()->create(['slug' => 'miss-malfoid', 'free_episode_count' => 1]);
    Episode::factory()->for($series)->watchable()->create(['number' => 1]);
    $locked = Episode::factory()->for($series)->create(['number' => 2]);
    Cut::factory()->for($locked)->create(['kind' => CutKind::Anime, 'status' => CutStatus::Ready, 'bunny_video_id' => 'anime-2']);
    Cut::factory()->for($locked)->create(['kind' => CutKind::Real, 'status' => CutStatus::Ready, 'bunny_video_id' => 'real-2']);
    Episode::factory()->for($series)->withCut(CutKind::Anime, CutStatus::Processing)->create(['number' => 3]);
    actingAsViewer(Viewer::factory()->create(['preferred_cut' => 'real']));

    $episodes = $this->getJson('/api/v1/series/miss-malfoid')->assertOk()->json('episodes');

    // The thumbnail of the Cut the Viewer would watch, signed for 6 hours (until 18:00 UTC).
    expect(array_column($episodes, 'frame_url', 'number'))->toBe([
        1 => null,
        2 => 'https://bunny.test/real-2/thumbnail.jpg?expires=1796148000',
        3 => null,
    ]);
});

it('shows no frame once Plus unlocks the Episode', function () {
    $series = Series::factory()->live()->create(['slug' => 'miss-malfoid', 'free_episode_count' => 0]);
    Episode::factory()->for($series)->watchable()->create(['number' => 1]);
    actingAsViewer(Viewer::factory()->plusUntil(now()->addWeek())->create());

    $this->getJson('/api/v1/series/miss-malfoid')
        ->assertJsonPath('episodes.0.access', 'granted')
        ->assertJsonPath('episodes.0.frame_url', null);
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
