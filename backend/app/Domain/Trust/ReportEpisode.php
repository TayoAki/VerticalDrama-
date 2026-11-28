<?php

declare(strict_types=1);

namespace App\Domain\Trust;

use App\Domain\Access\EpisodeAccess;
use App\Domain\Access\EpisodeUnavailable;
use App\Models\Episode;
use App\Models\Report;
use App\Models\Viewer;

/**
 * A Viewer reports an Episode, which puts it in Staff's queue (flow 20).
 * Any Episode a Viewer can see can be reported, Locked ones included, since
 * the feed shows them; one nobody can see (before its Drop, taken down) can't.
 */
final class ReportEpisode
{
    /**
     * @throws EpisodeUnavailable
     */
    public function __invoke(Viewer $viewer, Episode $episode, ReportReason $reason, ?string $details): Report
    {
        EpisodeAccess::ensureVisible($viewer, $episode);

        $report = new Report(['reason' => $reason, 'details' => $details]);
        $report->viewer()->associate($viewer);
        $report->episode()->associate($episode);
        $report->save();

        return $report;
    }
}
