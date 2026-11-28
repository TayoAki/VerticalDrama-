<?php

declare(strict_types=1);

namespace App\Domain\Trust;

use App\Models\Episode;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Staff take an Episode down, usually from a report (an IP claim, a character
 * who looks under 18). `EpisodeAccess` then rules it unavailable everywhere:
 * playback, the feed, Ballots and the web landing page all answer as if it
 * didn't exist. Every open report on it is resolved by the same Staff member.
 * `PutEpisodeBackUp` undoes it.
 */
final readonly class TakeDownEpisode
{
    public function __construct(private CloseReport $closeReport) {}

    public function __invoke(Episode $episode, User $staff): Episode
    {
        DB::transaction(function () use ($episode, $staff) {
            $episode->taken_down_at ??= now();
            $episode->save();

            Report::query()->whereBelongsTo($episode)->where('status', ReportStatus::Open)->get()
                ->each(fn (Report $report) => ($this->closeReport)($report, $staff, ReportStatus::Resolved));
        });

        return $episode;
    }
}
