<?php

declare(strict_types=1);

namespace App\Domain\Watching;

use App\Domain\Catalogue\CutKind;
use Carbon\CarbonImmutable;

/**
 * What a Viewer needs to play one Episode: a signed HLS playlist for one of its
 * Cuts, and where to start.
 */
final readonly class Playback
{
    /**
     * @param  list<CutKind>  $availableCuts
     */
    public function __construct(
        public string $url,
        public CarbonImmutable $expiresAt,
        public CutKind $cut,
        public array $availableCuts,
        public int $cliffhangerAtSeconds,
        public int $resumeAtSeconds,
    ) {}
}
