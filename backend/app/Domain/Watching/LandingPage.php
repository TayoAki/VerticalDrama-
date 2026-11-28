<?php

declare(strict_types=1);

namespace App\Domain\Watching;

use App\Domain\Links\Device;
use App\Models\Episode;
use App\Models\Series;

/**
 * Everything the web landing page shows for one Episode. A Free episode comes
 * with a signed playlist to play up to its Cliffhanger; a Locked one has none,
 * so the page can't leak any of its video.
 */
final readonly class LandingPage
{
    public function __construct(
        public Episode $episode,
        public ?string $playlistUrl,
        /** What the visitor is browsing on, which decides the "Continue watching" button. */
        public Device $device,
        /** The Episode's link: the page's canonical URL and the desktop QR code. */
        public string $link,
        /** Where "Continue watching" goes on a phone. */
        public string $continueUrl,
        /** The numeric App Store id, for Safari's Smart App Banner. */
        public ?string $appStoreId,
        /** The Meta Pixel to load, if one is set. */
        public ?string $pixelId,
    ) {}

    public function series(): Series
    {
        return $this->episode->series;
    }

    public function plays(): bool
    {
        return $this->playlistUrl !== null;
    }

    public function onDesktop(): bool
    {
        return $this->device === Device::Desktop;
    }
}
