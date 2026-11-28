<?php

declare(strict_types=1);

namespace App\Domain\Votes;

use App\Domain\Access\EpisodeAccess;
use App\Domain\Access\NoEpisodeAccess;
use App\Models\Option;
use App\Models\Viewer;
use App\Models\Vote;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Casts a Viewer's Ballot for one Option of a Vote and returns the results.
 * Only a Viewer who may watch the Episode votes on it (Episode access is
 * granted), only while the Vote is open, and only once.
 */
final class CastBallot
{
    /**
     * @throws NoEpisodeAccess unless Episode access is granted
     * @throws VoteClosed once the Vote has closed
     * @throws AlreadyVoted when the Viewer has a Ballot in this Vote
     */
    public function __invoke(Viewer $viewer, Vote $vote, Option $option): VoteResults
    {
        if ($option->vote_id !== $vote->id) {
            throw new InvalidArgumentException('The Option belongs to another Vote.');
        }

        $vote->loadMissing(['episode.series', 'episode.cuts']);
        EpisodeAccess::for($viewer, $vote->episode)->ensureGranted();
        if (! $vote->isOpen()) {
            throw new VoteClosed;
        }

        // The unique (vote, viewer) index is what keeps it to one Ballot, so two
        // requests racing each other can't both count. The transaction is a
        // savepoint inside an outer one, which Postgres needs to carry on after
        // the failed insert.
        try {
            DB::transaction(fn () => $vote->ballots()->create([
                'viewer_id' => $viewer->id,
                'option_id' => $option->id,
            ]));
        } catch (UniqueConstraintViolationException) {
            throw new AlreadyVoted;
        }

        return VoteResults::for($vote, $viewer);
    }
}
