<?php

declare(strict_types=1);

use App\Filament\Resources\Votes\Pages\CreateVote;
use App\Filament\Resources\Votes\Pages\EditVote;
use App\Filament\Resources\Votes\Pages\ListVotes;
use App\Models\Ballot;
use App\Models\Episode;
use App\Models\Series;
use App\Models\User;
use App\Models\Vote;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

/*
 * Staff attach a Vote with two Options to an Episode, watch its counts, close
 * it with the winning Option, and link the Episode that resolves it. What
 * Viewers then see is checked through the API, as the app would see it.
 */

beforeEach(function () {
    // Nothing here uploads files, so the clock can be frozen.
    $this->travelTo('2026-12-01 12:00:00');
    $this->actingAs(User::factory()->create());
    $this->series = Series::factory()->live()->create(['title' => 'Miss Malfoid']);
    $this->episode = Episode::factory()->for($this->series)->watchable()->create(['number' => 1, 'title' => 'Accident #1']);
});

/**
 * An Episode's Vote, as a new Viewer sees it in the app.
 *
 * @return array<string, mixed>|null
 */
function voteViewersSee(Episode $episode): ?array
{
    actingAsViewer();

    return test()->getJson("/api/v1/episodes/{$episode->id}/vote")->assertOk()->json('vote');
}

/**
 * The Episode's Vote with Ballots from new Viewers: `$first` for Option 1 and `$second` for Option 2.
 */
function voteWithBallots(Episode $episode, int $first, int $second): Vote
{
    $vote = Vote::factory()->for($episode)
        ->withOptions('“Professor, I want a new partner.”', 'She shrinks his ego. Literally.')
        ->create(['question' => 'Paired with Harry for the year. What does she do?']);
    Ballot::factory()->count($first)->for($vote->options[0])->create();
    Ballot::factory()->count($second)->for($vote->options[1])->create();

    return $vote;
}

it('lists every Vote for Staff, with its Episode and Options', function () {
    $vote = voteWithBallots($this->episode, 1, 0);

    $this->get('/admin/votes')->assertOk()
        ->assertSee('Miss Malfoid · EP 1')
        ->assertSee('Paired with Harry for the year. What does she do?')
        ->assertSee('She shrinks his ego. Literally.');
    $this->get("/admin/votes/{$vote->id}/edit")->assertOk()->assertSee('Close and pick winner');
    $this->get('/admin/votes/create')->assertOk();
});

it('lets Staff attach a Vote with two Options to an Episode', function () {
    Livewire::test(CreateVote::class)
        ->fillForm([
            'episode_id' => $this->episode->id,
            'question' => 'Paired with Harry for the year. What does she do?',
            'first_option' => '“Professor, I want a new partner.”',
            'second_option' => 'She shrinks his ego. Literally.',
            'closes_at' => '2026-12-08 17:00',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $vote = voteViewersSee($this->episode);
    expect($vote)->toMatchArray([
        'question' => 'Paired with Harry for the year. What does she do?',
        'status' => 'open',
        'closes_at' => '2026-12-08T17:00:00.000000Z',
    ])->and(array_column($vote['options'], 'label'))->toBe(['“Professor, I want a new partner.”', 'She shrinks his ego. Literally.']);
});

it('refuses a second Vote on the same Episode', function () {
    voteWithBallots($this->episode, 0, 0);

    Livewire::test(CreateVote::class)
        ->fillForm([
            'episode_id' => $this->episode->id,
            'question' => 'What does Harry say?',
            'first_option' => '“Malfoy.”',
            'second_option' => 'He says nothing.',
        ])
        ->call('create')
        ->assertHasFormErrors(['episode_id']);
});

it('lets Staff fix an Option’s wording', function () {
    $vote = voteWithBallots($this->episode, 1, 0);

    Livewire::test(EditVote::class, ['record' => $vote->getRouteKey()])
        ->assertSchemaStateSet(['first_option' => '“Professor, I want a new partner.”'])
        ->fillForm(['first_option' => '“Professor, I want a different partner.”'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(array_column(voteViewersSee($this->episode)['options'], 'label'))
        ->toBe(['“Professor, I want a different partner.”', 'She shrinks his ego. Literally.']);
});

it('shows Staff each Option’s live count and share, and the total', function () {
    $vote = voteWithBallots($this->episode, 3, 4);

    Livewire::test(ListVotes::class)
        ->assertTableColumnStateSet('first_option', '3 Ballots · 43%', $vote)
        ->assertTableColumnStateSet('second_option', '4 Ballots · 57%', $vote)
        ->assertTableColumnStateSet('ballots_count', 7, $vote);
});

it('closes a Vote with the winning Option Staff pick', function () {
    $vote = voteWithBallots($this->episode, 3, 4);

    Livewire::test(ListVotes::class)
        ->callAction(TestAction::make('close')->table($vote), data: ['winning_option_id' => $vote->options[1]->id])
        ->assertHasNoActionErrors()
        ->assertActionHidden(TestAction::make('close')->table($vote));

    expect(voteViewersSee($this->episode))->toMatchArray([
        'status' => 'closed',
        'winning_option_id' => $vote->options[1]->id,
        'total_ballots' => 7,
    ]);
    $this->postJson("/api/v1/votes/{$vote->id}/ballots", ['option_id' => $vote->options[0]->id])->assertUnprocessable();
});

it('offers the leading Option as the winner when closing', function () {
    $vote = voteWithBallots($this->episode, 2, 5);

    Livewire::test(ListVotes::class)
        ->mountAction(TestAction::make('close')->table($vote))
        ->assertActionDataSet(['winning_option_id' => $vote->options[1]->id]);
});

it('links the later Episode that resolves the Vote', function () {
    $vote = voteWithBallots($this->episode, 0, 0);
    $next = Episode::factory()->for($this->series)->watchable()->create(['number' => 2]);

    Livewire::test(EditVote::class, ['record' => $vote->getRouteKey()])
        ->fillForm(['resolved_by_episode_id' => $next->id])
        ->call('save')
        ->assertHasNoFormErrors();

    Livewire::test(EditVote::class, ['record' => $vote->getRouteKey()])
        ->assertSchemaStateSet(['resolved_by_episode_id' => $next->id]);
});

it('only lets a later Episode of the same Series resolve the Vote', function (Closure $episode) {
    $vote = voteWithBallots(Episode::factory()->for($this->series)->watchable()->create(['number' => 3]), 0, 0);

    Livewire::test(EditVote::class, ['record' => $vote->getRouteKey()])
        ->fillForm(['resolved_by_episode_id' => $episode()->id])
        ->call('save')
        ->assertHasFormErrors(['resolved_by_episode_id']);
})->with([
    'an earlier Episode' => fn () => test()->episode,
    'another Series’ Episode' => fn () => Episode::factory()->watchable()->create(['number' => 4]),
]);
