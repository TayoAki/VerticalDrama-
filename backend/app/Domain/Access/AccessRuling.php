<?php

declare(strict_types=1);

namespace App\Domain\Access;

/**
 * The three answers `EpisodeAccess` can give. The values are the API's
 * `EpisodeSummary.access` strings.
 */
enum AccessRuling: string
{
    /** The Viewer may play the Episode now. */
    case Granted = 'granted';

    /** The Episode is past the Free episode count and the Viewer has no Plus: show the paywall. */
    case Locked = 'locked';

    /** Nobody can play it now: not dropped, Series not Live, taken down, or no ready Cut. */
    case Unavailable = 'unavailable';
}
