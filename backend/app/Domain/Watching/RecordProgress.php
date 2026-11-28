<?php

declare(strict_types=1);

namespace App\Domain\Watching;

use App\Domain\Access\EpisodeAccess;
use App\Domain\Access\NoEpisodeAccess;
use App\Models\Episode;
use App\Models\Viewer;
use App\Models\WatchProgress;

/**
 * Saves where a Viewer is in an Episode they may watch. The latest report
 * wins, so rewatching a completed Episode makes it unfinished again until it
 * ends.
 */
final class RecordProgress
{
    /**
     * @throws NoEpisodeAccess unless Episode access is granted
     */
    public function __invoke(Viewer $viewer, Episode $episode, int $positionSeconds, bool $completed): void
    {
        $episode->loadMissing(['series', 'cuts']);
        EpisodeAccess::for($viewer, $episode)->ensureGranted();

        // An upsert, so the reports the app sends close together can't collide on the unique pair.
        WatchProgress::query()->upsert(
            [[
                'viewer_id' => $viewer->id,
                'episode_id' => $episode->id,
                'position_seconds' => $positionSeconds,
                'completed_at' => $completed ? now() : null,
            ]],
            uniqueBy: ['viewer_id', 'episode_id'],
            update: ['position_seconds', 'completed_at'],
        );
    }
}
