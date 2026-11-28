<?php

declare(strict_types=1);

namespace App\Domain\Access;

use App\Domain\Catalogue\CutKind;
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
 *     $access->ruling;          // AccessRuling::Granted | Locked | Unavailable
 *     $access->readyCuts;       // the Cuts that can play, when granted
 *     $access->paywall();       // what the paywall says, when locked
 *     $access->cutToShow($cut); // whose frame the paywall shows, when locked
 *     $access->ensureGranted(); // throws EpisodeLocked or EpisodeUnavailable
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
     * @param  Collection<int, Cut>  $lockedCuts  the ready Cuts of a Locked episode, for its frame
     */
    private function __construct(
        public AccessRuling $ruling,
        public Collection $readyCuts,
        private Episode $episode,
        private Collection $lockedCuts = new Collection,
    ) {}

    public static function for(?Viewer $viewer, Episode $episode): self
    {
        $readyCuts = $episode->cuts->filter(fn (Cut $cut) => $cut->isReady())->values();

        if ($episode->drops_at->isFuture()
            || ! $episode->series->isLive()
            || $episode->isTakenDown()
            || $readyCuts->isEmpty()) {
            return new self(AccessRuling::Unavailable, collect(), $episode);
        }

        if ($episode->number <= $episode->series->free_episode_count || $viewer?->hasPlus()) {
            return new self(AccessRuling::Granted, $readyCuts, $episode);
        }

        return new self(AccessRuling::Locked, collect(), $episode, lockedCuts: $readyCuts);
    }

    /**
     * The ruling for an Episode a Viewer is asking about directly (to like,
     * report or read its Vote), which they may do once they can see it:
     * granted or locked. It loads the Episode's Series and Cuts itself.
     *
     * @throws EpisodeUnavailable when nobody can see the Episode now
     */
    public static function ensureVisible(?Viewer $viewer, Episode $episode): self
    {
        $episode->loadMissing(['series', 'cuts']);
        $access = self::for($viewer, $episode);
        if ($access->ruling === AccessRuling::Unavailable) {
            throw new EpisodeUnavailable;
        }

        return $access;
    }

    public function isGranted(): bool
    {
        return $this->ruling === AccessRuling::Granted;
    }

    /**
     * The Cut to play: the one wanted if it is ready, otherwise the other
     * ready one. Null unless granted.
     */
    public function cutToPlay(CutKind $wanted): ?Cut
    {
        return $this->readyCuts->first(fn (Cut $cut) => $cut->kind === $wanted) ?? $this->readyCuts->first();
    }

    /**
     * The Cut whose frame a Locked episode shows behind its paywall, picked
     * like `cutToPlay`. A frame's token opens nothing else of the video
     * (`BunnyStream::thumbnailUrl`). Null unless locked.
     */
    public function cutToShow(CutKind $wanted): ?Cut
    {
        return $this->lockedCuts->first(fn (Cut $cut) => $cut->kind === $wanted) ?? $this->lockedCuts->first();
    }

    /**
     * The kinds of the ready Cuts, Anime before Real.
     *
     * @return list<CutKind>
     */
    public function availableCuts(): array
    {
        return array_values(array_filter(
            CutKind::cases(),
            fn (CutKind $kind) => $this->readyCuts->contains(fn (Cut $cut) => $cut->kind === $kind),
        ));
    }

    /**
     * The paywall's context when the Episode is Locked: its Series, its number
     * and how many Episodes remain from it (itself included) to the latest that
     * has dropped. Null unless locked. It counts with a query, so ask only when
     * showing it.
     */
    public function paywall(): ?Paywall
    {
        if ($this->ruling !== AccessRuling::Locked) {
            return null;
        }

        $series = $this->episode->series;

        return new Paywall(
            series: $series,
            episodeNumber: $this->episode->number,
            remainingEpisodeCount: $series->droppedEpisodes()->where('number', '>=', $this->episode->number)->count(),
        );
    }

    /**
     * @throws EpisodeLocked when the Viewer needs Plus first
     * @throws EpisodeUnavailable when nobody can play it now
     */
    public function ensureGranted(): void
    {
        match ($this->ruling) {
            AccessRuling::Granted => null,
            AccessRuling::Locked => throw new EpisodeLocked($this->paywall()),
            AccessRuling::Unavailable => throw new EpisodeUnavailable,
        };
    }
}
