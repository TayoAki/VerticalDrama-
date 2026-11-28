<?php

declare(strict_types=1);

namespace App\Domain\Access;

/**
 * Nobody can play the Episode now: before its Drop, Series not Live, taken
 * down, or no ready Cut.
 */
final class EpisodeUnavailable extends NoEpisodeAccess
{
    public function __construct()
    {
        parent::__construct('The Episode is unavailable.');
    }
}
