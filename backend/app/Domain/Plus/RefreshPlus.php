<?php

declare(strict_types=1);

namespace App\Domain\Plus;

use App\Integrations\RevenueCat\PlusEntitlement;
use App\Integrations\RevenueCat\RevenueCat;
use App\Integrations\RevenueCat\RevenueCatUnavailable;
use App\Models\Viewer;

/**
 * Pulls a Viewer's Plus from RevenueCat's REST API and mirrors it. The app
 * asks for this right after a purchase or a restore, so a Locked episode
 * unlocks before the webhook arrives (ADR 0003).
 *
 * A Viewer that Sign in with Apple merged anonymous Viewers into is one person
 * with several App User IDs, and RevenueCat keeps a purchase under the id that
 * made it until a restore moves it. So RevenueCat is asked about each of them,
 * and the Viewer gets whichever Plus lasts longest.
 */
final readonly class RefreshPlus
{
    public function __construct(private RevenueCat $revenueCat, private MirrorPlus $mirrorPlus) {}

    /**
     * @throws RevenueCatUnavailable
     */
    public function __invoke(Viewer $viewer): Viewer
    {
        $plus = $this->revenueCat->plusFor($viewer->id);
        foreach ($viewer->mergedViewers()->pluck('id') as $mergedId) {
            $merged = $this->revenueCat->plusFor($mergedId);
            $plus = self::lastsLonger($merged, $plus) ? $merged : $plus;
        }

        ($this->mirrorPlus)($viewer, $plus);

        return $viewer;
    }

    private static function lastsLonger(PlusEntitlement $plus, PlusEntitlement $than): bool
    {
        return $plus->expiresAt !== null && ($than->expiresAt === null || $plus->expiresAt->isAfter($than->expiresAt));
    }
}
