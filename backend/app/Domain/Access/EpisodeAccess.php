<?php

declare(strict_types=1);

namespace App\Domain\Access;

use App\Models\Cut;
use App\Models\Episode;
use App\Models\Viewer;
use Illuminate\Support\Collection;

/**
 * Episode access: whether a Viewer may play an Episode right now. This is the
 * only place the rule lives; playback, the web landing page, Ballots, the feed
 * and every Episode list ask it.
 *
 *     $access = EpisodeAccess::for($viewer, $episode);
 *     $access->ruling;     // AccessRuling::Granted | Locked | Unavailable
 *     $access->readyCuts;  // the Cuts that can play, when granted
 *
 * The rule, in order:
 * 1. Unavailable before the Episode's Drop, while its Series isn't Live, once
 *    it is taken down, or while none of its Cuts is ready. Plus doesn't change this.
 * 2. Granted for a Free episode (number at or below the Free episode count).
 * 3. Granted for any other Episode if the Viewer has Plus.
 * 4. Otherwise locked.
 *
 * It reads `$episode->series` and `$episode->cuts`, so eager-load both when
 * asking about many Episodes.
 */
final readonly class EpisodeAccess
{
    /**
     * @param  Collection<int, Cut>  $readyCuts
     */
    private function __construct(
        public AccessRuling $ruling,
        public Collection $readyCuts,
    ) {}

    public static function for(?Viewer $viewer, Episode $episode): self
    {
        $readyCuts = $episode->cuts->filter(fn (Cut $cut) => $cut->isReady())->values();

        if ($episode->drops_at->isFuture()
            || ! $episode->series->isLive()
            || $episode->taken_down_at !== null
            || $readyCuts->isEmpty()) {
            return new self(AccessRuling::Unavailable, collect());
        }

        if ($episode->number <= $episode->series->free_episode_count || $viewer?->hasPlus()) {
            return new self(AccessRuling::Granted, $readyCuts);
        }

        return new self(AccessRuling::Locked, collect());
    }
}
