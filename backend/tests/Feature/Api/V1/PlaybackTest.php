<?php

declare(strict_types=1);

use App\Domain\Catalogue\CutKind;
use App\Domain\Catalogue\CutStatus;
use App\Models\Cut;
use App\Models\Episode;
use App\Models\Series;
use App\Models\Viewer;
use Carbon\CarbonImmutable;

/*
 * POST /episodes/{id}/playback: a signed playlist URL when Episode access is
 * granted, the Paywall when it is locked, and 404 when it is unavailable.
 */

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00:00');
});

it('hands out a signed playlist URL for a Free episode that stops working in 6 hours', function () {
    $series = Series::factory()->live()->create(['free_episode_count' => 7]);
    $episode = Episode::factory()->for($series)
        ->has(Cut::factory()->state(['kind' => CutKind::Anime, 'bunny_video_id' => 'guid-anime-1']))
        ->create(['number' => 1, 'cliffhanger_at_seconds' => 55]);
    actingAsViewer();

    $response = $this->postJson("/api/v1/episodes/{$episode->id}/playback");

    // 2026-12-01 18:00:00 UTC
    $response->assertOk()->assertExactJson([
        'url' => 'https://bunny.test/guid-anime-1/playlist.m3u8?expires=1796148000',
        'expires_at' => '2026-12-01T18:00:00.000000Z',
        'cut' => 'anime',
        'available_cuts' => ['anime'],
        'cliffhanger_at_seconds' => 55,
        'resume_at_seconds' => 0,
    ]);
});

it('says when the URL stops working to the second it was signed for', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 12:00:00.750'));
    $episode = Episode::factory()->for(Series::factory()->live())->watchable()->create(['number' => 1]);
    actingAsViewer();

    $response = $this->postJson("/api/v1/episodes/{$episode->id}/playback")->assertOk();

    expect($response->json('expires_at'))->toBe('2026-12-01T18:00:00.000000Z')
        ->and($response->json('url'))->toEndWith('?expires=1796148000');
});

/**
 * A Free episode with an Anime and a Real Cut, in the given statuses.
 */
function episodeWithBothCuts(CutStatus $anime, CutStatus $real): Episode
{
    return Episode::factory()->for(Series::factory()->live())
        ->has(Cut::factory()->state(['kind' => CutKind::Anime, 'status' => $anime, 'bunny_video_id' => 'guid-anime']))
        ->has(Cut::factory()->state(['kind' => CutKind::Real, 'status' => $real, 'bunny_video_id' => 'guid-real']))
        ->create(['number' => 1]);
}

it('plays the Viewer’s preferred Cut and lists both', function () {
    $episode = episodeWithBothCuts(anime: CutStatus::Ready, real: CutStatus::Ready);
    actingAsViewer(Viewer::factory()->create(['preferred_cut' => 'real']));

    $this->postJson("/api/v1/episodes/{$episode->id}/playback")
        ->assertOk()
        ->assertJsonPath('cut', 'real')
        ->assertJsonPath('url', 'https://bunny.test/guid-real/playlist.m3u8?expires=1796148000')
        ->assertJsonPath('available_cuts', ['anime', 'real']);
});

it('falls back to the other Cut when the preferred one isn’t ready', function () {
    $episode = episodeWithBothCuts(anime: CutStatus::Ready, real: CutStatus::Processing);
    actingAsViewer(Viewer::factory()->create(['preferred_cut' => 'real']));

    $this->postJson("/api/v1/episodes/{$episode->id}/playback")
        ->assertOk()
        ->assertJsonPath('cut', 'anime')
        ->assertJsonPath('url', 'https://bunny.test/guid-anime/playlist.m3u8?expires=1796148000')
        ->assertJsonPath('available_cuts', ['anime']);
});

it('plays the Cut the Viewer asks for', function () {
    $episode = episodeWithBothCuts(anime: CutStatus::Ready, real: CutStatus::Ready);
    actingAsViewer(Viewer::factory()->create(['preferred_cut' => 'anime']));

    $this->postJson("/api/v1/episodes/{$episode->id}/playback", ['cut' => 'real'])
        ->assertOk()
        ->assertJsonPath('cut', 'real');
});

it('falls back to the other Cut when the Cut asked for isn’t ready', function (CutStatus $real) {
    $episode = episodeWithBothCuts(anime: CutStatus::Ready, real: $real);
    actingAsViewer(Viewer::factory()->create(['preferred_cut' => 'real']));

    $this->postJson("/api/v1/episodes/{$episode->id}/playback", ['cut' => 'real'])
        ->assertOk()
        ->assertJsonPath('cut', 'anime')
        ->assertJsonPath('url', 'https://bunny.test/guid-anime/playlist.m3u8?expires=1796148000')
        ->assertJsonPath('available_cuts', ['anime']);
})->with([
    'still processing' => CutStatus::Processing,
    'failed to encode' => CutStatus::Failed,
]);

it('falls back to the only Cut when the Episode has none of the kind asked for', function () {
    $episode = Episode::factory()->for(Series::factory()->live())
        ->has(Cut::factory()->state(['kind' => CutKind::Real, 'bunny_video_id' => 'guid-real-only']))
        ->create(['number' => 1]);
    actingAsViewer();

    $this->postJson("/api/v1/episodes/{$episode->id}/playback", ['cut' => 'anime'])
        ->assertOk()
        ->assertJsonPath('cut', 'real')
        ->assertJsonPath('url', 'https://bunny.test/guid-real-only/playlist.m3u8?expires=1796148000')
        ->assertJsonPath('available_cuts', ['real']);
});

it('plays the Cut a Viewer saved with PATCH /me on every later Episode', function () {
    $series = Series::factory()->live()->create();
    $episodes = collect([1, 2])->map(fn (int $number) => Episode::factory()->for($series)
        ->withCut(CutKind::Anime, CutStatus::Ready)->withCut(CutKind::Real, CutStatus::Ready)
        ->create(['number' => $number]));
    actingAsViewer();

    $this->patchJson('/api/v1/me', ['preferred_cut' => 'real'])->assertOk();

    foreach ($episodes as $episode) {
        $this->postJson("/api/v1/episodes/{$episode->id}/playback")
            ->assertOk()
            ->assertJsonPath('cut', 'real')
            ->assertJsonPath('available_cuts', ['anime', 'real']);
    }
});

it('rejects a Cut that is neither Anime nor Real', function () {
    $episode = episodeWithBothCuts(anime: CutStatus::Ready, real: CutStatus::Ready);
    actingAsViewer();

    $this->postJson("/api/v1/episodes/{$episode->id}/playback", ['cut' => 'director'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('cut');
});

it('answers 402 with the Paywall at the Paywall point for a Viewer without Plus', function () {
    $series = Series::factory()->live()->create(['title' => 'Miss Malfoid', 'free_episode_count' => 7]);
    Episode::factory()->for($series)->watchable()->count(20)->sequence(fn ($sequence) => ['number' => $sequence->index + 1])->create();
    $episode8 = $series->episodes()->where('number', 8)->first();
    actingAsViewer();

    $this->postJson("/api/v1/episodes/{$episode8->id}/playback")
        ->assertStatus(402)
        ->assertExactJson([
            'paywall' => [
                'series_id' => $series->id,
                'series_title' => 'Miss Malfoid',
                'episode_number' => 8,
                'remaining_episode_count' => 13,
            ],
        ]);
});

it('answers 404 for an Episode nobody can play now, even with Plus', function (Episode $episode) {
    actingAsViewer(Viewer::factory()->plusUntil(now()->addWeek())->create());

    $this->postJson("/api/v1/episodes/{$episode->id}/playback")->assertNotFound();
})->with([
    'before its Drop' => fn () => Episode::factory()->for(Series::factory()->live())->watchable()
        ->create(['number' => 1, 'drops_at' => '2026-12-01 12:00:01']),
    'in a Coming soon Series' => fn () => Episode::factory()->for(Series::factory()->comingSoon())->watchable()
        ->create(['number' => 1]),
    'taken down' => fn () => Episode::factory()->for(Series::factory()->live())->watchable()
        ->create(['number' => 1, 'taken_down_at' => '2026-12-01 11:00:00']),
    'with no ready Cut' => fn () => Episode::factory()->for(Series::factory()->live())
        ->withCut(CutKind::Anime, CutStatus::Processing)->withCut(CutKind::Real, CutStatus::Failed)
        ->create(['number' => 1]),
]);

it('answers 404 for an Episode that does not exist', function () {
    actingAsViewer();

    $this->postJson('/api/v1/episodes/999/playback')->assertNotFound();
});

it('requires a Viewer token', function () {
    $episode = Episode::factory()->for(Series::factory()->live())->watchable()->create(['number' => 1]);

    $this->postJson("/api/v1/episodes/{$episode->id}/playback")->assertUnauthorized();
});

it('leaves Episodes before their Drop out of the Paywall’s remaining count', function () {
    $series = Series::factory()->live()->create(['free_episode_count' => 7]);
    Episode::factory()->for($series)->watchable()->count(20)->sequence(fn ($sequence) => [
        'number' => $sequence->index + 1,
        // Episodes 1–12 have dropped; 13–20 drop one a day from tomorrow.
        'drops_at' => $sequence->index < 12 ? '2026-11-30 17:00:00' : now()->addDays($sequence->index - 11),
    ])->create();
    $episode8 = $series->episodes()->where('number', 8)->first();
    actingAsViewer();

    $this->postJson("/api/v1/episodes/{$episode8->id}/playback")
        ->assertStatus(402)
        ->assertJsonPath('paywall.remaining_episode_count', 5);
});

it('plays a Locked episode for a Viewer with Plus', function () {
    $series = Series::factory()->live()->create(['free_episode_count' => 7]);
    $episode = Episode::factory()->for($series)->watchable()->create(['number' => 8]);
    actingAsViewer(Viewer::factory()->plusUntil(now()->addWeek())->create());

    $this->postJson("/api/v1/episodes/{$episode->id}/playback")
        ->assertOk()
        ->assertJsonPath('cut', 'anime');
});
