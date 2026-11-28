<?php

declare(strict_types=1);

namespace App\Domain\Trust;

use App\Models\Report;
use App\Models\User;
use InvalidArgumentException;

/**
 * Staff close an open report: resolved when they acted on it, dismissed when
 * nothing needed doing. Either way it leaves the queue, marked with who
 * closed it and when.
 */
final class CloseReport
{
    public function __invoke(Report $report, User $staff, ReportStatus $outcome): Report
    {
        if ($outcome === ReportStatus::Open) {
            throw new InvalidArgumentException('A report is closed as resolved or dismissed.');
        }

        $report->forceFill([
            'status' => $outcome,
            'resolved_by' => $staff->id,
            'resolved_at' => now(),
        ])->save();

        return $report;
    }
}
