<?php

declare(strict_types=1);

use Database\Seeders\CatalogueSeeder;
use Database\Seeders\VoteSeeder;

/*
 * The launch slate's fan votes: an open Vote on each of Miss Malfoid's Free
 * episodes, as a Viewer sees them in the app.
 */

beforeEach(function () {
    $this->seed([CatalogueSeeder::class, VoteSeeder::class]);
    actingAsViewer();
});

/**
 * Miss Malfoid's Votes by Episode number, as the app reads them.
 *
 * @return array<int, array<string, mixed>|null>
 */
function missMalfoidVotes(): array
{
    $items = test()->getJson('/api/v1/feed')->assertOk()->json('items');

    return collect($items)->mapWithKeys(fn (array $item) => [
        $item['episode']['number'] => test()->getJson("/api/v1/episodes/{$item['episode']['id']}/vote")->assertOk()->json('vote'),
    ])->all();
}

it('seeds an open Vote with two Options on each of Miss Malfoid’s episodes 1–7', function () {
    $items = $this->getJson('/api/v1/feed')->assertOk()->json('items');
    expect(array_column(array_column($items, 'episode'), 'number'))->toBe(range(1, 20))
        ->and(array_column($items, 'has_vote'))->toBe([...array_fill(0, 7, true), ...array_fill(0, 13, false)]);

    $votes = missMalfoidVotes();
    foreach (range(1, 7) as $number) {
        expect($votes[$number]['status'])->toBe('open')
            ->and($votes[$number]['question'])->not->toBe('')
            ->and($votes[$number]['options'])->toHaveCount(2);
    }
    expect($votes[1]['question'])->toBe('Paired with Harry for the year. What does she do?');
});

it('can run again without duplicating anything', function () {
    $before = missMalfoidVotes();

    $this->seed(VoteSeeder::class);

    expect(missMalfoidVotes())->toBe($before);
});
