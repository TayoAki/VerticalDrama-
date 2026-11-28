<?php

declare(strict_types=1);

namespace App\Domain\Watching;

use App\Domain\Catalogue\SeriesStatus;
use App\Models\Episode;
use App\Models\Series;
use App\Models\Viewer;
use App\Models\WatchProgress;
use Illuminate\Database\Eloquent\Collection;

/**
 * The For You feed: up to 20 Episodes of the Viewer's current Series, in
 * number order, that they swipe through. Locked and unavailable Episodes stay
 * in, so the app can show the paywall or say so; Episodes before their Drop
 * are invisible and left out.
 *
 * The Series is the one `$fromEpisodeId` belongs to, else the Live Series the
 * Viewer watched most recently, else the first Live one by sort order. The feed
 * starts at `$fromEpisodeId`, else at the Viewer's Resume point there.
 */
final class Feed
{
    /** The most Episodes one answer lists. */
    public const int LENGTH = 20;

    /**
     * Each Episode comes with its `series` (counting its dropped Episodes),
     * its `cuts`, the Viewer's `watchProgress` and whether it has a Vote
     * (`vote_exists`).
     *
     * A `$fromEpisodeId` the Viewer can't see (unknown, or before its Drop)
     * is ignored, so a stale link still opens the feed.
     *
     * @return Collection<int, Episode>
     */
    public function for(Viewer $viewer, ?int $fromEpisodeId = null): Collection
    {
        $from = $fromEpisodeId === null ? null : Episode::query()->dropped()->find($fromEpisodeId);

        $series = $from?->series ?? $this->lastWatchedLiveSeries($viewer) ?? Series::query()
            ->where('status', SeriesStatus::Live)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();
        if ($series === null) {
            return new Collection;
        }

        $series->loadCount('droppedEpisodes');
        $episodes = $series->droppedEpisodes()
            ->with(['cuts', 'watchProgress' => fn ($query) => $query->whereBelongsTo($viewer)])
            ->withExists('vote')
            ->get();

        $start = $from === null
            ? $this->resumeIndex($episodes, $viewer)
            : $episodes->search(fn (Episode $episode) => $episode->is($from));

        return $episodes->slice($start, self::LENGTH)->values();
    }

    private function lastWatchedLiveSeries(Viewer $viewer): ?Series
    {
        return WatchProgress::query()
            ->whereBelongsTo($viewer)
            ->whereHas('episode.series', fn ($query) => $query->where('status', SeriesStatus::Live))
            ->latest('updated_at')
            ->latest('id')
            ->first()
            ?->episode
            ->series;
    }

    /**
     * Where the Viewer's Resume point is in the Series' Episodes: the Episode
     * they last reported progress in, or, once they completed it, the first
     * Episode after it they haven't completed. With nothing left, it stays on
     * the last one watched; with no progress at all, it is episode 1.
     *
     * @param  Collection<int, Episode>  $episodes
     */
    private function resumeIndex(Collection $episodes, Viewer $viewer): int
    {
        $lastWatched = $episodes
            ->filter(fn (Episode $episode) => $episode->progressOf($viewer) !== null)
            ->sortByDesc(fn (Episode $episode) => [$episode->progressOf($viewer)->updated_at, $episode->progressOf($viewer)->id])
            ->keys()
            ->first();
        if ($lastWatched === null) {
            return 0;
        }
        if (! $episodes[$lastWatched]->progressOf($viewer)->isCompleted()) {
            return $lastWatched;
        }

        $next = $episodes->slice($lastWatched + 1)
            ->search(fn (Episode $episode) => ! ($episode->progressOf($viewer)?->isCompleted() ?? false));

        return $next === false ? $lastWatched : $next;
    }
}
