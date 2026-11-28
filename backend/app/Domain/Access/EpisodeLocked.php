<?php

declare(strict_types=1);

namespace App\Domain\Access;

/**
 * The Episode is Locked for this Viewer: show the paywall.
 */
final class EpisodeLocked extends NoEpisodeAccess
{
    public function __construct(public readonly Paywall $paywall)
    {
        parent::__construct('The Episode is Locked.');
    }
}
