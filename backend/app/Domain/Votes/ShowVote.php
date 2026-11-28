<?php

declare(strict_types=1);

namespace App\Domain\Votes;

use App\Domain\Access\AccessRuling;
use App\Domain\Access\EpisodeAccess;
use App\Domain\Access\EpisodeUnavailable;
use App\Models\Episode;
use App\Models\Viewer;

/**
 * An Episode's Vote, as one Viewer sees it. The Vote of a Locked episode can
 * be read (only Ballots need Episode access), but the Vote of an Episode
 * nobody can watch now stays as invisible as the Episode.
 */
final class ShowVote
{
    /**
     * @return VoteResults|null null when the Episode has no Vote
     *
     * @throws EpisodeUnavailable before the Episode's Drop, once it is taken down, and so on
     */
    public function __invoke(Viewer $viewer, Episode $episode): ?VoteResults
    {
        $episode->loadMissing(['series', 'cuts', 'vote']);
        if (EpisodeAccess::for($viewer, $episode)->ruling === AccessRuling::Unavailable) {
            throw new EpisodeUnavailable;
        }

        return $episode->vote === null ? null : VoteResults::for($episode->vote, $viewer);
    }
}
