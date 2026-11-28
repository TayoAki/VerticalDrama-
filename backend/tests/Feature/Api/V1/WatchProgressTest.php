<?php

declare(strict_types=1);

use App\Models\Episode;
use App\Models\Series;

/*
 * PUT /episodes/{id}/progress: where a Viewer stopped in an Episode. Playback
 * resumes there, and Episode lists show it.
 */

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00:00');
});

/** The `resume_at_seconds` playback answers for this Episode right now. */
function resumeAt(Episode $episode): int
{
    return test()->postJson("/api/v1/episodes/{$episode->id}/playback")->assertOk()->json('resume_at_seconds');
}

it('resumes playback where the Viewer stopped', function () {
    $episode = Episode::factory()->for(Series::factory()->live())->watchable()->create(['number' => 3]);
    actingAsViewer();

    $this->putJson("/api/v1/episodes/{$episode->id}/progress", ['position_seconds' => 21, 'completed' => false])
        ->assertNoContent();

    expect(resumeAt($episode))->toBe(21);
});

it('keeps the latest position, in whole seconds', function () {
    $episode = Episode::factory()->for(Series::factory()->live())->watchable()->create(['number' => 3]);
    actingAsViewer();

    $this->putJson("/api/v1/episodes/{$episode->id}/progress", ['position_seconds' => 10, 'completed' => false]);
    $this->putJson("/api/v1/episodes/{$episode->id}/progress", ['position_seconds' => 31.8, 'completed' => false]);

    expect(resumeAt($episode))->toBe(31);
});

it('plays a completed Episode from the start', function () {
    $episode = Episode::factory()->for(Series::factory()->live())->watchable()->create(['number' => 3]);
    actingAsViewer();

    $this->putJson("/api/v1/episodes/{$episode->id}/progress", ['position_seconds' => 58, 'completed' => true])
        ->assertNoContent();

    expect(resumeAt($episode))->toBe(0);
});

it('keeps each Viewer’s progress to themselves', function () {
    $episode = Episode::factory()->for(Series::factory()->live()->state(['slug' => 'miss-malfoid']))->watchable()
        ->create(['number' => 3]);
    actingAsViewer();
    $this->putJson("/api/v1/episodes/{$episode->id}/progress", ['position_seconds' => 21, 'completed' => false]);

    actingAsViewer();

    expect(resumeAt($episode))->toBe(0)
        ->and($this->getJson('/api/v1/series/miss-malfoid')->json('episodes.0.progress_seconds'))->toBe(0);
});

it('shows the Viewer’s progress on each Episode of the Series page', function () {
    $series = Series::factory()->live()->create(['slug' => 'miss-malfoid']);
    [$first, $second] = Episode::factory()->for($series)->watchable()->count(3)
        ->sequence(['number' => 1], ['number' => 2], ['number' => 3])->create();
    actingAsViewer();
    $this->putJson("/api/v1/episodes/{$first->id}/progress", ['position_seconds' => 57, 'completed' => true]);
    $this->putJson("/api/v1/episodes/{$second->id}/progress", ['position_seconds' => 21, 'completed' => false]);

    $episodes = $this->getJson('/api/v1/series/miss-malfoid')->assertOk()->json('episodes');

    expect(array_map(fn (array $episode) => [$episode['number'], $episode['progress_seconds'], $episode['completed']], $episodes))
        ->toBe([[1, 57, true], [2, 21, false], [3, 0, false]]);
});

it('refuses progress on an Episode the Viewer can’t watch', function (Episode $episode) {
    actingAsViewer();

    $this->putJson("/api/v1/episodes/{$episode->id}/progress", ['position_seconds' => 21, 'completed' => false])
        ->assertForbidden();
})->with([
    'Locked' => fn () => Episode::factory()->for(Series::factory()->live()->state(['free_episode_count' => 7]))->watchable()
        ->create(['number' => 8]),
    'unavailable' => fn () => Episode::factory()->for(Series::factory()->live())->watchable()
        ->create(['number' => 1, 'taken_down_at' => '2026-12-01 11:00:00']),
]);

it('requires a position and whether the Episode was completed', function (array $body, string $invalid) {
    $episode = Episode::factory()->for(Series::factory()->live())->watchable()->create(['number' => 1]);
    actingAsViewer();

    $this->putJson("/api/v1/episodes/{$episode->id}/progress", $body)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($invalid);
})->with([
    'no position' => [['completed' => false], 'position_seconds'],
    'a negative position' => [['position_seconds' => -1, 'completed' => false], 'position_seconds'],
    'no completed flag' => [['position_seconds' => 21], 'completed'],
]);

it('requires a Viewer token', function () {
    $episode = Episode::factory()->for(Series::factory()->live())->watchable()->create(['number' => 1]);

    $this->putJson("/api/v1/episodes/{$episode->id}/progress", ['position_seconds' => 21, 'completed' => false])
        ->assertUnauthorized();
});
