<?php

declare(strict_types=1);

namespace App\Domain\Trust;

/**
 * Where a report is in Staff's queue: open until Staff resolve it (acting on
 * it, perhaps by taking the Episode down) or dismiss it (no action needed).
 */
enum ReportStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
    case Dismissed = 'dismissed';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
