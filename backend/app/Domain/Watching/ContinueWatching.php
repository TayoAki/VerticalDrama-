<?php

declare(strict_types=1);

namespace App\Domain\Watching;

use App\Domain\Catalogue\SeriesStatus;
use App\Models\HiddenSeries;
use App\Models\Series;
use App\Models\Viewer;

/**
 * Continue watching: the Live Series a Viewer has started and not finished,
 * each at its Resume point, most recently watched first.
 *
 * Removing a Series hides it without touching the Viewer's progress, so the
 * feed still opens at the Resume point. It comes back once the Viewer reports
 * progress in it again; a report in the same second as the removal doesn't count.
 */
final class ContinueWatching
{
    /**
     * Each item's Series is loaded for a SeriesCard, and its Episode for an
     * EpisodeSummary.
     *
     * @return list<ContinueWatchingItem>
     */
    public function for(Viewer $viewer): array
    {
        $started = Series::query()
            ->where('status', SeriesStatus::Live)
            ->whereHas('droppedEpisodes.watchProgress', fn ($query) => $query->whereBelongsTo($viewer))
            ->withCount('droppedEpisodes')
            ->withExists(Series::cardStateOf($viewer))
            ->with([
                'droppedEpisodes.cuts',
                'droppedEpisodes.watchProgress' => fn ($query) => $query->whereBelongsTo($viewer),
            ])
            ->get();
        $hiddenAt = HiddenSeries::query()->whereBelongsTo($viewer)->pluck('hidden_at', 'series_id');

        $items = [];
        foreach ($started as $series) {
            $resume = ResumePoint::in($series->droppedEpisodes, $viewer);
            $hidden = $hiddenAt->get($series->id);
            if ($resume === null
                || $resume->finished
                || ($hidden !== null && ! $resume->lastProgress->updated_at->isAfter($hidden))) {
                continue;
            }
            $items[] = new ContinueWatchingItem($series, $resume);
        }

        usort($items, fn (ContinueWatchingItem $a, ContinueWatchingItem $b) => [$b->resume->lastProgress->updated_at, $b->resume->lastProgress->id]
            <=> [$a->resume->lastProgress->updated_at, $a->resume->lastProgress->id]);

        return $items;
    }

    /**
     * Hides the Series from the Viewer's Continue watching until they watch it again.
     */
    public function remove(Viewer $viewer, Series $series): void
    {
        HiddenSeries::query()->upsert(
            [['viewer_id' => $viewer->id, 'series_id' => $series->id, 'hidden_at' => now()]],
            uniqueBy: ['viewer_id', 'series_id'],
            update: ['hidden_at'],
        );
    }
}
