<?php

declare(strict_types=1);

namespace App\Domain\Engagement;

use App\Models\SavedSeries;
use App\Models\Series;
use App\Models\Viewer;
use Illuminate\Database\Eloquent\Collection;

/**
 * My List: the Series a Viewer has saved, most recently saved first. Any
 * Series a Viewer can find can be saved, Coming soon ones included. Saving
 * and removing are idempotent.
 */
final class MyList
{
    public function add(Viewer $viewer, Series $series): void
    {
        // Insert-or-ignore, so two saves sent at once can't collide on the unique pair.
        SavedSeries::query()->insertOrIgnore([
            'viewer_id' => $viewer->id,
            'series_id' => $series->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function remove(Viewer $viewer, Series $series): void
    {
        SavedSeries::query()->whereBelongsTo($viewer)->whereBelongsTo($series)->delete();
    }

    /**
     * Loaded for SeriesCards: counting dropped Episodes, and `saved`.
     *
     * @return Collection<int, Series>
     */
    public function of(Viewer $viewer): Collection
    {
        return Series::query()
            ->select('series.*')
            ->join('saved_series', 'saved_series.series_id', '=', 'series.id')
            ->where('saved_series.viewer_id', $viewer->id)
            ->withCount('droppedEpisodes')
            ->withExists(Series::cardStateOf($viewer))
            // A save is never re-inserted, so the latest one has the highest id.
            ->orderByDesc('saved_series.id')
            ->get();
    }
}
