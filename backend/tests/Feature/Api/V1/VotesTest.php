<?php

declare(strict_types=1);

use App\Models\Ballot;
use App\Models\Episode;
use App\Models\Series;
use App\Models\Viewer;
use App\Models\Vote;
use Illuminate\Support\Facades\DB;

/*
 * Fan votes: GET /episodes/{id}/vote shows an Episode's Vote, and
 * POST /votes/{id}/ballots casts the Viewer's one Ballot in it. Counts and
 * percentages stay hidden until the Viewer has voted or the Vote is closed.
 */

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00:00');
    $this->series = Series::factory()->live()->create(['free_episode_count' => 7]);
});

/**
 * A watchable Episode of the test's Series with a Vote on it.
 *
 * @param  array<string, mixed>  $attributes
 */
function episodeWithVote(int $number = 1, array $attributes = []): Episode
{
    $episode = Episode::factory()->for(test()->series)->watchable()->create(['number' => $number]);
    Vote::factory()->for($episode)
        ->withOptions('“Professor, I want a new partner.”', 'She shrinks his ego. Literally.')
        ->create(['question' => 'Paired with Harry for the year. What does she do?', ...$attributes]);

    return $episode;
}

it('shows an open Vote’s question and two Options, without counts before the Viewer votes', function () {
    $episode = episodeWithVote(attributes: ['closes_at' => '2026-12-08 17:00:00']);
    $vote = $episode->vote;
    actingAsViewer();

    $this->getJson("/api/v1/episodes/{$episode->id}/vote")->assertOk()->assertExactJson([
        'vote' => [
            'id' => $vote->id,
            'question' => 'Paired with Harry for the year. What does she do?',
            'status' => 'open',
            'closes_at' => '2026-12-08T17:00:00.000000Z',
            'options' => [
                ['id' => $vote->options[0]->id, 'label' => '“Professor, I want a new partner.”'],
                ['id' => $vote->options[1]->id, 'label' => 'She shrinks his ego. Literally.'],
            ],
            'my_option_id' => null,
            'winning_option_id' => null,
            'next_episode_drops_at' => null,
        ],
    ]);
});

/**
 * Ballots from `$count` other Viewers for the Option at `$position`.
 */
function ballotsFromOthers(Vote $vote, int $position, int $count): void
{
    Ballot::factory()->count($count)->for($vote->options->firstWhere('position', $position))->create();
}

it('counts the Viewer’s Ballot and shows the results: counts, percentages, their pick and the total', function () {
    $episode = episodeWithVote();
    $vote = $episode->vote;
    ballotsFromOthers($vote, position: 1, count: 2);
    ballotsFromOthers($vote, position: 2, count: 4);
    actingAsViewer();
    [$first, $second] = $vote->options;

    $response = $this->postJson("/api/v1/votes/{$vote->id}/ballots", ['option_id' => $first->id]);

    $response->assertCreated()->assertExactJson([
        'vote' => [
            'id' => $vote->id,
            'question' => 'Paired with Harry for the year. What does she do?',
            'status' => 'open',
            'closes_at' => null,
            'options' => [
                ['id' => $first->id, 'label' => '“Professor, I want a new partner.”', 'ballot_count' => 3, 'percent' => 43],
                ['id' => $second->id, 'label' => 'She shrinks his ego. Literally.', 'ballot_count' => 4, 'percent' => 57],
            ],
            'my_option_id' => $first->id,
            'total_ballots' => 7,
            'winning_option_id' => null,
            'next_episode_drops_at' => null,
        ],
    ]);
    // The Viewer sees the same results when they come back.
    expect($this->getJson("/api/v1/episodes/{$episode->id}/vote")->json())->toBe($response->json());
});

it('shows the Vote of a Locked episode, without its counts', function () {
    $episode = episodeWithVote(8);
    ballotsFromOthers($episode->vote, position: 1, count: 2);
    actingAsViewer();

    $this->getJson("/api/v1/episodes/{$episode->id}/vote")->assertOk()
        ->assertJsonPath('vote.question', 'Paired with Harry for the year. What does she do?')
        ->assertJsonMissingPath('vote.total_ballots')
        ->assertJsonMissingPath('vote.options.0.ballot_count');
});

// No check runs before the insert: the unique (vote, viewer) index is what
// refuses the second Ballot, so two requests racing each other get the same 409.
it('counts one Ballot per Viewer, which can’t be changed', function () {
    $vote = episodeWithVote()->vote;
    ballotsFromOthers($vote, position: 2, count: 1);
    actingAsViewer();
    [$first, $second] = $vote->options;
    $this->postJson("/api/v1/votes/{$vote->id}/ballots", ['option_id' => $first->id])->assertCreated();

    $this->postJson("/api/v1/votes/{$vote->id}/ballots", ['option_id' => $first->id])->assertConflict();
    $this->postJson("/api/v1/votes/{$vote->id}/ballots", ['option_id' => $second->id])->assertConflict();

    $this->getJson("/api/v1/episodes/{$vote->episode_id}/vote")
        ->assertJsonPath('vote.my_option_id', $first->id)
        ->assertJsonPath('vote.options.0.ballot_count', 1)
        ->assertJsonPath('vote.options.1.ballot_count', 1)
        ->assertJsonPath('vote.total_ballots', 2);
});

it('lets only a Viewer who can watch the Episode vote on it', function (int $number, Closure $viewer, int $status) {
    $vote = episodeWithVote($number)->vote;
    actingAsViewer($viewer());

    $this->postJson("/api/v1/votes/{$vote->id}/ballots", ['option_id' => $vote->options[0]->id])->assertStatus($status);
})->with([
    'a Free episode, without Plus' => [7, fn () => Viewer::factory()->create(), 201],
    'a Locked episode, without Plus' => [8, fn () => Viewer::factory()->create(), 403],
    'a Locked episode, with Plus' => [8, fn () => Viewer::factory()->plusUntil(now()->addDay())->create(), 201],
    'a Locked episode, once Plus expired' => [8, fn () => Viewer::factory()->plusUntil(now()->subMinute())->create(), 403],
]);

it('takes no Ballots on an Episode nobody can watch now', function () {
    $episode = episodeWithVote();
    $episode->update(['taken_down_at' => '2026-12-01 11:00:00']);
    actingAsViewer();

    $this->postJson("/api/v1/votes/{$episode->vote->id}/ballots", ['option_id' => $episode->vote->options[0]->id])
        ->assertForbidden();
});

it('takes no Ballots once the Vote has closed', function (array $closing) {
    $vote = episodeWithVote(attributes: $closing)->vote;
    actingAsViewer();

    $this->postJson("/api/v1/votes/{$vote->id}/ballots", ['option_id' => $vote->options[0]->id])
        ->assertUnprocessable();

    expect($this->getJson("/api/v1/episodes/{$vote->episode_id}/vote")->json('vote.my_option_id'))->toBeNull();
})->with([
    'closed by Staff' => [['closed_at' => '2026-12-01 11:00:00']],
    'past its closing time' => [['closes_at' => '2026-12-01 12:00:00']],
]);

it('stays open until its closing time', function () {
    $vote = episodeWithVote(attributes: ['closes_at' => '2026-12-01 12:00:01'])->vote;
    actingAsViewer();

    $this->postJson("/api/v1/votes/{$vote->id}/ballots", ['option_id' => $vote->options[0]->id])
        ->assertCreated()
        ->assertJsonPath('vote.status', 'open');
});

it('refuses an Option of another Vote', function () {
    $vote = episodeWithVote(1)->vote;
    $other = episodeWithVote(2)->vote;
    actingAsViewer();

    $this->postJson("/api/v1/votes/{$vote->id}/ballots", ['option_id' => $other->options[0]->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('option_id');
});

it('shows a closed Vote’s winning Option and its results to every Viewer', function () {
    $episode = episodeWithVote();
    $vote = $episode->vote;
    ballotsFromOthers($vote, position: 1, count: 1);
    ballotsFromOthers($vote, position: 2, count: 3);
    $vote->forceFill(['closed_at' => '2026-12-01 11:00:00', 'winning_option_id' => $vote->options[1]->id])->save();
    actingAsViewer();

    $this->getJson("/api/v1/episodes/{$episode->id}/vote")->assertOk()
        ->assertJsonPath('vote.status', 'closed')
        ->assertJsonPath('vote.winning_option_id', $vote->options[1]->id)
        ->assertJsonPath('vote.my_option_id', null)
        ->assertJsonPath('vote.options.0.percent', 25)
        ->assertJsonPath('vote.options.1.percent', 75)
        ->assertJsonPath('vote.total_ballots', 4);
});

it('names no winner while the Vote is open', function () {
    $vote = episodeWithVote()->vote;
    $vote->forceFill(['winning_option_id' => $vote->options[1]->id])->save();
    actingAsViewer();

    $this->getJson("/api/v1/episodes/{$vote->episode_id}/vote")->assertJsonPath('vote.winning_option_id', null);
});

it('shows 0% for both Options of a Vote that closed without Ballots', function () {
    $vote = episodeWithVote(attributes: ['closed_at' => '2026-12-01 11:00:00'])->vote;
    actingAsViewer();

    $options = $this->getJson("/api/v1/episodes/{$vote->episode_id}/vote")->json('vote.options');

    expect(array_column($options, 'percent'))->toBe([0, 0])
        ->and(array_column($options, 'ballot_count'))->toBe([0, 0]);
});

it('rounds percentages so they add up to 100', function (int $first, int $second, array $percents) {
    $vote = episodeWithVote(attributes: ['closed_at' => '2026-12-01 11:00:00'])->vote;
    ballotsFromOthers($vote, position: 1, count: $first);
    ballotsFromOthers($vote, position: 2, count: $second);
    actingAsViewer();

    $options = $this->getJson("/api/v1/episodes/{$vote->episode_id}/vote")->json('vote.options');

    expect(array_column($options, 'percent'))->toBe($percents);
})->with([
    '1 of 3' => [1, 2, [33, 67]],
    '2 of 3' => [2, 1, [67, 33]],
    'half and half' => [1, 1, [50, 50]],
    'all for one' => [0, 2, [0, 100]],
    '1 of 8' => [1, 7, [13, 87]],
]);

it('requires a Viewer token', function () {
    $vote = episodeWithVote()->vote;

    $this->getJson("/api/v1/episodes/{$vote->episode_id}/vote")->assertUnauthorized();
    $this->postJson("/api/v1/votes/{$vote->id}/ballots", ['option_id' => $vote->options[0]->id])->assertUnauthorized();
});

it('flags the feed’s Episodes that have a Vote, open or closed', function () {
    episodeWithVote(1);
    Episode::factory()->for($this->series)->watchable()->create(['number' => 2]);
    episodeWithVote(3, ['closed_at' => '2026-12-01 11:00:00']);
    episodeWithVote(8);
    actingAsViewer();

    $items = $this->getJson('/api/v1/feed')->assertOk()->json('items');

    expect(array_column($items, 'has_vote'))->toBe([true, false, true, true]);
});

it('builds the feed in the same number of queries however many Episodes have Votes', function () {
    foreach (range(1, 2) as $number) {
        episodeWithVote($number);
    }
    actingAsViewer();
    $queriesFor = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        test()->getJson('/api/v1/feed')->assertOk();

        return count(DB::getQueryLog());
    };
    $withTwo = $queriesFor();

    foreach (range(3, 10) as $number) {
        episodeWithVote($number);
    }

    expect($queriesFor())->toBe($withTwo);
});

it('says when the Series’ next Episode drops, for the results card', function () {
    $episode = episodeWithVote(1);
    Episode::factory()->for($this->series)->watchable()->create(['number' => 3, 'drops_at' => '2026-12-03 17:00:00']);
    Episode::factory()->for($this->series)->watchable()->create(['number' => 2, 'drops_at' => '2026-12-02 17:00:00']);
    // Taken down before it drops, so it won't.
    Episode::factory()->for($this->series)->watchable()->create(['number' => 4, 'drops_at' => '2026-12-01 18:00:00', 'taken_down_at' => '2026-12-01 09:00:00']);
    actingAsViewer();

    $this->getJson("/api/v1/episodes/{$episode->id}/vote")->assertJsonPath('vote.next_episode_drops_at', '2026-12-02T17:00:00.000000Z');
    $this->postJson("/api/v1/votes/{$episode->vote->id}/ballots", ['option_id' => $episode->vote->options[0]->id])
        ->assertCreated()
        ->assertJsonPath('vote.next_episode_drops_at', '2026-12-02T17:00:00.000000Z');
});

/**
 * Episode 1 with a Vote that Episode 2 resolves, and a Viewer who cast a
 * Ballot for the Option at `$picked` while it was open. Staff then close it
 * with the Option at `$won` as the winner (or leave it open).
 *
 * @return array{Viewer, Episode, Episode}
 */
function voterOnAResolvedVote(int $picked, ?int $won): array
{
    $voted = episodeWithVote(1);
    $resolving = Episode::factory()->for(test()->series)->watchable()->create(['number' => 2]);
    $vote = $voted->vote;
    $vote->forceFill(['resolved_by_episode_id' => $resolving->id])->save();
    $viewer = actingAsViewer();
    test()->postJson("/api/v1/votes/{$vote->id}/ballots", ['option_id' => $vote->options[$picked - 1]->id])->assertCreated();
    if ($won !== null) {
        $vote->forceFill(['closed_at' => now(), 'winning_option_id' => $vote->options[$won - 1]->id])->save();
    }

    return [$viewer, $voted, $resolving];
}

it('says “You voted for this” on the Episode that resolves a Vote the Viewer’s pick won', function () {
    [, $voted] = voterOnAResolvedVote(picked: 2, won: 2);

    $items = $this->getJson("/api/v1/feed?from_episode={$voted->id}")->assertOk()->json('items');

    expect(array_column($items, 'voted_for_this'))->toBe([false, true]);
});

it('doesn’t say it when the Viewer’s pick lost, the Vote is still open, or someone else voted', function () {
    [, $voted] = voterOnAResolvedVote(picked: 1, won: 2);
    $votedFor = fn () => array_column($this->getJson("/api/v1/feed?from_episode={$voted->id}")->assertOk()->json('items'), 'voted_for_this');
    expect($votedFor())->toBe([false, false]);

    // A winner stored on a Vote that is still open isn't one yet.
    $voted->vote->forceFill(['closed_at' => null, 'winning_option_id' => $voted->vote->options[0]->id])->save();
    expect($votedFor())->toBe([false, false]);

    $voted->vote->forceFill(['closed_at' => now()])->save();
    expect($votedFor())->toBe([false, true]);
    actingAsViewer();
    expect($votedFor())->toBe([false, false]);
});

it('works out “You voted for this” in the same number of queries however many Episodes resolve Votes', function () {
    $viewer = actingAsViewer();
    $resolveWithBallots = function (int $from, int $to) use ($viewer) {
        foreach (range($from, $to) as $number) {
            $vote = episodeWithVote($number)->vote;
            $resolving = Episode::factory()->for(test()->series)->watchable()->create(['number' => $number + 10]);
            Ballot::factory()->for($vote->options[0])->for($viewer)->create();
            $vote->forceFill(['resolved_by_episode_id' => $resolving->id, 'closed_at' => now(), 'winning_option_id' => $vote->options[0]->id])->save();
        }
    };
    $queriesFor = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        test()->getJson('/api/v1/feed')->assertOk();

        return count(DB::getQueryLog());
    };
    $resolveWithBallots(1, 2);
    $withTwo = $queriesFor();

    $resolveWithBallots(3, 9);

    expect($queriesFor())->toBe($withTwo);
});

it('answers null for an Episode without a Vote', function () {
    $episode = Episode::factory()->for($this->series)->watchable()->create(['number' => 1]);
    actingAsViewer();

    $this->getJson("/api/v1/episodes/{$episode->id}/vote")->assertOk()->assertExactJson(['vote' => null]);
});

it('keeps the Vote of an Episode nobody can watch out of sight', function (array $episode) {
    $hidden = episodeWithVote();
    $hidden->update($episode);
    actingAsViewer();

    $this->getJson("/api/v1/episodes/{$hidden->id}/vote")->assertNotFound();
})->with([
    'before its Drop' => [['drops_at' => '2026-12-02 17:00:00']],
    'taken down' => [['taken_down_at' => '2026-12-01 11:00:00']],
]);
