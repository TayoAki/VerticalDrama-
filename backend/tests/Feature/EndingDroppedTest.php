<?php

declare(strict_types=1);

use App\Models\Ballot;
use App\Models\Episode;
use App\Models\PushToken;
use App\Models\Series;
use App\Models\Viewer;
use App\Models\Vote;

/*
 * "Your ending dropped": once the Episode that resolves a Vote Drops, the
 * scheduled `votes:notify-ending-dropped` command pushes to every Viewer with
 * a Ballot in it, once.
 */

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00:00');
    $this->series = Series::factory()->live()->create(['title' => 'Miss Malfoid']);
    $this->episodeSeven = Episode::factory()->for($this->series)->watchable()->create(['number' => 7]);
    $this->episodeEight = Episode::factory()->for($this->series)->watchable()->create(['number' => 8, 'drops_at' => '2026-12-02 17:00:00']);
    $this->vote = Vote::factory()->for($this->episodeSeven)->create(['resolved_by_episode_id' => $this->episodeEight->id]);
});

/**
 * A Viewer with a Ballot in the test's Vote and a device for each token.
 */
function voterWithDevice(string ...$tokens): Viewer
{
    $viewer = Viewer::factory()->create();
    Ballot::factory()->for($viewer)->for(test()->vote->options[0])->create();
    foreach ($tokens as $token) {
        PushToken::factory()->for($viewer)->create(['token' => $token]);
    }

    return $viewer;
}

it('pushes “Your ending dropped” to every voter once the resolving Episode Drops, opening that Episode', function () {
    voterWithDevice('ExponentPushToken[voter-a]');
    voterWithDevice('ExponentPushToken[voter-b]', 'ExponentPushToken[voter-b-tablet]');
    PushToken::factory()->create(['token' => 'ExponentPushToken[did-not-vote]']);

    $this->artisan('votes:notify-ending-dropped')->assertSuccessful();
    expect(expoPush()->sent())->toBe([]);

    $this->travelTo('2026-12-02 17:00:00');
    $this->artisan('votes:notify-ending-dropped')->assertSuccessful();

    expect(pushedTokens())->toBe(['ExponentPushToken[voter-a]', 'ExponentPushToken[voter-b-tablet]', 'ExponentPushToken[voter-b]']);
    $push = expoPush()->sentTo('ExponentPushToken[voter-a]')[0];
    expect($push->title)->toBe('Your ending dropped')
        ->and($push->body)->toBe('Miss Malfoid EP 8 is out. See if your pick won.')
        // The app opens the feed at this Episode when it's tapped.
        ->and($push->data)->toBe(['episode_id' => $this->episodeEight->id]);
});

it('tells each voter once, however often the command runs', function () {
    voterWithDevice('ExponentPushToken[voter-a]');
    $this->travelTo('2026-12-02 17:00:00');

    $this->artisan('votes:notify-ending-dropped')->assertSuccessful();
    $this->artisan('votes:notify-ending-dropped')->assertSuccessful();
    $this->travelTo('2026-12-03 09:00:00');
    $this->artisan('votes:notify-ending-dropped')->assertSuccessful();

    expect(pushedTokens())->toBe(['ExponentPushToken[voter-a]']);
});

it('waits while the resolving Episode can’t be watched, and tells nobody for a Vote nothing resolves', function () {
    voterWithDevice('ExponentPushToken[voter-a]');
    $this->episodeEight->update(['taken_down_at' => '2026-12-02 09:00:00']);
    $unresolved = Vote::factory()->for(Episode::factory()->for($this->series)->watchable()->create(['number' => 6]))->create();
    Ballot::factory()->for($unresolved->options[0])->create();
    $this->travelTo('2026-12-02 17:00:00');

    $this->artisan('votes:notify-ending-dropped')->assertSuccessful();
    expect(expoPush()->sent())->toBe([]);

    $this->episodeEight->update(['taken_down_at' => null]);
    $this->artisan('votes:notify-ending-dropped')->assertSuccessful();
    expect(pushedTokens())->toBe(['ExponentPushToken[voter-a]']);
});

it('runs every minute on the scheduler', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('* * * * *  php artisan votes:notify-ending-dropped')->assertSuccessful();
});
