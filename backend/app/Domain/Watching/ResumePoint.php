<?php

declare(strict_types=1);

namespace App\Domain\Watching;

use App\Models\Episode;
use App\Models\Viewer;
use App\Models\WatchProgress;
use Illuminate\Database\Eloquent\Collection;

/**
 * A Viewer's Resume point in one Series: the Episode they last reported
 * progress in, or, once they completed it, the first Episode after it they
 * haven't completed. With nothing left after it, the Viewer has finished the
 * Series and the point stays on the last Episode watched.
 *
 * The feed opens here, and Continue watching lists the Series that aren't
 * finished at this point.
 */
final readonly class ResumePoint
{
    private function __construct(
        /** The Episode's position in the list the point was found in. */
        public int $index,
        public Episode $episode,
        /** Where to start the Episode: where the Viewer left it, or 0. */
        public int $positionSeconds,
        /** The Viewer's latest progress report in the Series. */
        public WatchProgress $lastProgress,
        public bool $finished,
    ) {}

    /**
     * @param  Collection<int, Episode>  $episodes  one Series' dropped Episodes in number order, each with the Viewer's `watchProgress` loaded
     * @return self|null null when the Viewer hasn't watched any of them
     */
    public static function in(Collection $episodes, Viewer $viewer): ?self
    {
        $episodes = $episodes->values();
        $lastWatched = $episodes
            ->filter(fn (Episode $episode) => $episode->progressOf($viewer) !== null)
            ->sortByDesc(fn (Episode $episode) => [$episode->progressOf($viewer)->updated_at, $episode->progressOf($viewer)->id])
            ->keys()
            ->first();
        if ($lastWatched === null) {
            return null;
        }

        $lastProgress = $episodes[$lastWatched]->progressOf($viewer);
        $index = $lastWatched;
        if ($lastProgress->isCompleted()) {
            $next = $episodes->slice($lastWatched + 1)
                ->search(fn (Episode $episode) => ! ($episode->progressOf($viewer)?->isCompleted() ?? false));
            $index = $next === false ? $lastWatched : $next;
        }

        $episode = $episodes[$index];

        return new self(
            index: $index,
            episode: $episode,
            positionSeconds: $episode->progressOf($viewer)?->resumeAtSeconds() ?? 0,
            lastProgress: $lastProgress,
            finished: $index === $lastWatched && $lastProgress->isCompleted(),
        );
    }
}
