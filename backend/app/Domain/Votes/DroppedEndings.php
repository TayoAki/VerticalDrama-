<?php

declare(strict_types=1);

namespace App\Domain\Votes;

use App\Domain\Access\AccessRuling;
use App\Domain\Access\EpisodeAccess;
use App\Models\Vote;
use Illuminate\Database\Eloquent\Collection;

/**
 * Votes whose voters are due "Your ending dropped": the Episode that resolves
 * the Vote has Dropped and can be watched (its Series is Live, it isn't taken
 * down and a Cut is ready), and they haven't been told yet.
 */
final class DroppedEndings
{
    /**
     * Each Vote comes with its `resolvedByEpisode` and that Episode's `series`.
     *
     * @return Collection<int, Vote>
     */
    public function due(): Collection
    {
        return Vote::query()
            ->whereNull('voters_notified_at')
            ->whereHas('resolvedByEpisode', fn ($episodes) => $episodes->dropped())
            ->with(['resolvedByEpisode.series', 'resolvedByEpisode.cuts'])
            ->get()
            // Locked is fine: a voter without Plus who taps the push sees the paywall.
            ->filter(fn (Vote $vote) => EpisodeAccess::for(null, $vote->resolvedByEpisode)->ruling !== AccessRuling::Unavailable)
            ->values();
    }
}
