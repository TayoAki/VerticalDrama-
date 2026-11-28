<?php

declare(strict_types=1);

namespace App\Domain\Votes;

use App\Models\Episode;
use App\Models\Vote;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Saves a Vote that Staff write in the CMS (or the seeder writes): its
 * question, closing time, exactly two Options and, once it exists, the later
 * Episode of the same Series that resolves it.
 */
final class SaveVote
{
    /**
     * @param  array{0: string, 1: string}  $options  the two Options' labels, in the order Viewers see them
     */
    public function __invoke(
        Vote $vote,
        Episode $episode,
        string $question,
        array $options,
        DateTimeInterface|string|null $closesAt = null,
        ?Episode $resolvedBy = null,
    ): Vote {
        if ($resolvedBy !== null && ($resolvedBy->series_id !== $episode->series_id || $resolvedBy->number <= $episode->number)) {
            throw new InvalidArgumentException('A Vote is resolved by a later Episode of the same Series.');
        }

        return DB::transaction(function () use ($vote, $episode, $question, $options, $closesAt, $resolvedBy) {
            $vote->episode()->associate($episode);
            $vote->resolvedByEpisode()->associate($resolvedBy);
            $vote->fill(['question' => $question, 'closes_at' => $closesAt])->save();

            foreach (array_values($options) as $index => $label) {
                $vote->options()->updateOrCreate(['position' => $index + 1], ['label' => $label]);
            }

            return $vote;
        });
    }
}
