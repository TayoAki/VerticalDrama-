<?php

declare(strict_types=1);

namespace App\Domain\Access;

use App\Models\Series;

/**
 * What the paywall says when a Viewer without Plus reaches a Locked episode:
 * which Series and Episode, and how many Episodes remain from there.
 */
final readonly class Paywall
{
    public function __construct(
        public Series $series,
        public int $episodeNumber,
        public int $remainingEpisodeCount,
    ) {}
}
