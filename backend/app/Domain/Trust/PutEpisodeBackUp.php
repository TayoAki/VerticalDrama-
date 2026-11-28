<?php

declare(strict_types=1);

namespace App\Domain\Trust;

use App\Models\Episode;

/**
 * Staff put a taken-down Episode back, e.g. after a takedown by mistake or a
 * rights holder's claim that turned out wrong. Viewers can see it again as
 * `EpisodeAccess` rules.
 */
final class PutEpisodeBackUp
{
    public function __invoke(Episode $episode): Episode
    {
        $episode->update(['taken_down_at' => null]);

        return $episode;
    }
}
