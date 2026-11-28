<?php

declare(strict_types=1);

namespace App\Domain\Plus;

use App\Integrations\RevenueCat\RevenueCat;
use App\Integrations\RevenueCat\RevenueCatUnavailable;
use App\Models\Viewer;

/**
 * Pulls a Viewer's Plus from RevenueCat's REST API and mirrors it. The app
 * asks for this right after a purchase or a restore, so a Locked episode
 * unlocks before the webhook arrives (ADR 0003).
 */
final readonly class RefreshPlus
{
    public function __construct(private RevenueCat $revenueCat, private MirrorPlus $mirrorPlus) {}

    /**
     * @throws RevenueCatUnavailable
     */
    public function __invoke(Viewer $viewer): Viewer
    {
        ($this->mirrorPlus)($viewer, $this->revenueCat->plusFor($viewer->id));

        return $viewer;
    }
}
