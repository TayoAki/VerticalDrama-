<?php

declare(strict_types=1);

use App\Models\Episode;
use App\Models\Series;
use App\Models\Viewer;

/*
 * PUT|DELETE /episodes/{id}/like: a Viewer likes an Episode, and everyone sees
 * its like count. Both are idempotent and answer `{liked, like_count}`.
 */

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00:00');
});

/**
 * Episode $number of a Live Series with Episodes 1..10 (1–7 free), all dropped and watchable.
 */
function likeableEpisode(int $number = 3): Episode
{
    $series = Series::factory()->live()->create(['free_episode_count' => 7]);
    Episode::factory()->for($series)->watchable()->count(10)
        ->sequence(fn ($sequence) => ['number' => $sequence->index + 1])
        ->create();

    return $series->episodes()->where('number', $number)->firstOrFail();
}

/**
 * The feed item for `$episode`, as the Viewer signed in now sees it.
 *
 * @return array<string, mixed>
 */
function feedItemFor(Episode $episode): array
{
    $items = test()->getJson("/api/v1/feed?from_episode={$episode->id}")->assertOk()->json('items');

    return $items[0];
}

it('counts a like, which every Viewer sees in the feed and only the liker sees as liked', function () {
    $episode = likeableEpisode();
    actingAsViewer();

    $this->putJson("/api/v1/episodes/{$episode->id}/like")
        ->assertOk()
        ->assertExactJson(['liked' => true, 'like_count' => 1]);
    expect(feedItemFor($episode))->toMatchArray(['like_count' => 1, 'liked' => true]);

    actingAsViewer();
    expect(feedItemFor($episode))->toMatchArray(['like_count' => 1, 'liked' => false]);
    $this->putJson("/api/v1/episodes/{$episode->id}/like")
        ->assertOk()
        ->assertExactJson(['liked' => true, 'like_count' => 2]);
});

it('takes a like back', function () {
    $episode = likeableEpisode();
    $other = Viewer::factory()->create();
    actingAsViewer($other);
    $this->putJson("/api/v1/episodes/{$episode->id}/like")->assertOk();
    actingAsViewer();
    $this->putJson("/api/v1/episodes/{$episode->id}/like")->assertOk();

    $this->deleteJson("/api/v1/episodes/{$episode->id}/like")
        ->assertOk()
        ->assertExactJson(['liked' => false, 'like_count' => 1]);
    expect(feedItemFor($episode))->toMatchArray(['like_count' => 1, 'liked' => false]);
});

it('counts a Viewer’s like once, however often they send it', function () {
    $episode = likeableEpisode();
    actingAsViewer();

    $this->putJson("/api/v1/episodes/{$episode->id}/like")->assertOk();
    $this->putJson("/api/v1/episodes/{$episode->id}/like")
        ->assertOk()
        ->assertExactJson(['liked' => true, 'like_count' => 1]);

    $this->deleteJson("/api/v1/episodes/{$episode->id}/like")->assertOk();
    $this->deleteJson("/api/v1/episodes/{$episode->id}/like")
        ->assertOk()
        ->assertExactJson(['liked' => false, 'like_count' => 0]);
});

it('lets a Viewer without Plus like a Locked episode they see in the feed', function () {
    $episode = likeableEpisode(8);
    actingAsViewer();

    $this->putJson("/api/v1/episodes/{$episode->id}/like")
        ->assertOk()
        ->assertExactJson(['liked' => true, 'like_count' => 1]);
    expect(feedItemFor($episode))->toMatchArray(['like_count' => 1, 'liked' => true]);
});

it('can’t like or unlike an Episode the Viewer can’t see', function (Closure $unavailable) {
    $episode = likeableEpisode();
    $unavailable($episode);
    actingAsViewer();

    $this->putJson("/api/v1/episodes/{$episode->id}/like")->assertNotFound();
    $this->deleteJson("/api/v1/episodes/{$episode->id}/like")->assertNotFound();
})->with([
    'before its Drop' => fn (Episode $episode) => $episode->update(['drops_at' => '2026-12-02 17:00:00']),
    'taken down' => fn (Episode $episode) => $episode->update(['taken_down_at' => '2026-12-01 11:00:00']),
    'its Series is Coming soon' => fn (Episode $episode) => $episode->series->update(['status' => 'coming_soon']),
]);

it('answers 404 for an Episode that doesn’t exist', function () {
    actingAsViewer();

    $this->putJson('/api/v1/episodes/999/like')->assertNotFound();
});

it('requires a Viewer token', function () {
    $episode = likeableEpisode();

    $this->putJson("/api/v1/episodes/{$episode->id}/like")->assertUnauthorized();
    $this->deleteJson("/api/v1/episodes/{$episode->id}/like")->assertUnauthorized();
});
