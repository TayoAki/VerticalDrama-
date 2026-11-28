<?php

declare(strict_types=1);

namespace App\Domain\Votes;

use App\Models\Option;
use App\Models\Vote;
use InvalidArgumentException;

/**
 * Staff close a Vote and pick its winning Option, which goes into the story
 * sheet for the Episode that resolves it. A Vote past its closing time is
 * already closed and only gets its winner.
 */
final class CloseVote
{
    public function __invoke(Vote $vote, Option $winner): Vote
    {
        if ($winner->vote_id !== $vote->id) {
            throw new InvalidArgumentException('The winning Option belongs to another Vote.');
        }

        $vote->forceFill([
            'closed_at' => $vote->closed_at ?? ($vote->closes_at?->isPast() ? $vote->closes_at : now()),
            'winning_option_id' => $winner->id,
        ])->save();

        return $vote;
    }
}
