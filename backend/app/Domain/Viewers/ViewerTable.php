<?php

declare(strict_types=1);

namespace App\Domain\Viewers;

/**
 * A table that holds a Viewer's own rows (by `viewer_id`), and what happens
 * to them when the Viewer merges into another after Sign in with Apple, or
 * deletes their account. `ViewerTable::all()` lists every one: a ticket that
 * adds such a table adds one line there.
 */
final readonly class ViewerTable
{
    private function __construct(
        public string $name,
        /** The column that is unique alongside `viewer_id`, if any: the one thing both Viewers can't each keep a row for. */
        public ?string $uniqueBy,
        /** When both Viewers have a row for the same thing, the row whose value here is later wins; null keeps the surviving Viewer's. */
        public ?string $laterWins,
        /** Whether deleting the account deletes the rows. Rows that stay are only counts, tied to an anonymised Viewer. */
        public bool $forgottenOnDelete,
    ) {}

    /**
     * @return list<self>
     */
    public static function all(): array
    {
        return [
            new self('watch_progress', uniqueBy: 'episode_id', laterWins: 'updated_at', forgottenOnDelete: true),
            // A Vote's results stay as they were counted, even after the voter deletes their account.
            new self('ballots', uniqueBy: 'vote_id', laterWins: null, forgottenOnDelete: false),
            new self('likes', uniqueBy: 'episode_id', laterWins: null, forgottenOnDelete: true),
            new self('saved_series', uniqueBy: 'series_id', laterWins: null, forgottenOnDelete: true),
            new self('hidden_series', uniqueBy: 'series_id', laterWins: 'hidden_at', forgottenOnDelete: true),
            new self('reminders', uniqueBy: 'series_id', laterWins: null, forgottenOnDelete: true),
            // A token is one device, unique on its own, so the merged Viewer's devices just move.
            // Deleting forgets them, or the phone would keep getting the deleted Viewer's pushes.
            new self('push_tokens', uniqueBy: null, laterWins: null, forgottenOnDelete: true),
            // Staff still need a report after its reporter has gone.
            new self('reports', uniqueBy: null, laterWins: null, forgottenOnDelete: false),
        ];
    }
}
