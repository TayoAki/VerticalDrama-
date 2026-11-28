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
     * its `cuts`, the Viewer's `watchProgress`, `likes_count`, whether the
     * Viewer `liked` it, whether it has a Vote (`vote_exists`) and whether it
     * resolves a Vote the Viewer's pick won (`voted_for_this`).
     *
     * A `$fromEpisodeId` the Viewer can't see (unknown, before its Drop, or
     * of a Series that isn't Live) is ignored, so a stale link still opens
     * the feed.
     *
     * @return Collection<int, Episode>
     */
    public function for(Viewer $viewer, ?int $fromEpisodeId = null): Collection
    {
        $from = $fromEpisodeId === null ? null : Episode::query()
            ->dropped()
            ->whereHas('series', fn ($query) => $query->where('status', SeriesStatus::Live))
            ->find($fromEpisodeId);

        $seriesId = $from?->series_id ?? $this->lastWatchedLiveSeriesId($viewer) ?? Series::query()
            ->where('status', SeriesStatus::Live)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->value('id');
        $series = $seriesId === null ? null : Series::query()->asCardsFor($viewer)->find($seriesId);
        if ($series === null) {
            return new Collection;
        }

        $episodes = $series->droppedEpisodes()
            ->with(['cuts', 'watchProgress' => fn ($query) => $query->whereBelongsTo($viewer)])
            ->withCount('likes')
            ->withExists(['likes as liked' => fn ($query) => $query->whereBelongsTo($viewer)])
            ->withExists('vote')
            ->withExists(Episode::votedForBy($viewer))
            ->get();

        $start = $from === null
            ? ResumePoint::in($episodes, $viewer)?->index ?? 0
            : $episodes->search(fn (Episode $episode) => $episode->is($from));

        return $episodes->slice($start, self::LENGTH)->values();
    }

    private function lastWatchedLiveSeriesId(Viewer $viewer): ?int
    {
        return WatchProgress::query()
            ->whereBelongsTo($viewer)
            ->whereHas('episode.series', fn ($query) => $query->where('status', SeriesStatus::Live))
            ->latest('updated_at')
            ->latest('id')
            ->first()
            ?->episode
            ->series_id;
    }
}
