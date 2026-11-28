<?php

declare(strict_types=1);

namespace App\Domain\Watching;

use App\Models\Episode;

/**
 * What the web landing page shows for one Episode. A Free episode comes with
 * a signed playlist to play up to its Cliffhanger; a Locked one has none, so
 * the page can't leak any of its video.
 */
final readonly class LandingPage
{
    public function __construct(
        public Episode $episode,
        public ?string $playlistUrl,
    ) {}

    public function plays(): bool
    {
        return $this->playlistUrl !== null;
    }
}
