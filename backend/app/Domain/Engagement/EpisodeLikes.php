<?php

declare(strict_types=1);

namespace App\Domain\Engagement;

/**
 * An Episode's like count, and whether the Viewer asking is one of the likers.
 */
final readonly class EpisodeLikes
{
    public function __construct(
        public bool $liked,
        public int $count,
    ) {}
}
