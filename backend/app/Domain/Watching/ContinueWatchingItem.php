<?php

declare(strict_types=1);

namespace App\Domain\Watching;

use App\Models\Series;

/**
 * One Series in Continue watching, at the Viewer's Resume point.
 */
final readonly class ContinueWatchingItem
{
    public function __construct(
        public Series $series,
        public ResumePoint $resume,
    ) {}
}
