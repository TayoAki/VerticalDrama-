<?php

declare(strict_types=1);

namespace App\Domain\Plus;

use App\Domain\Viewers\MergeChain;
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
 * made it until a restore moves it. So RevenueCat is asked about each of them
 * (`MergeChain::idsMergedInto()`), and the Viewer gets whichever Plus lasts
 * longest.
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
        foreach (MergeChain::idsMergedInto($viewer) as $mergedId) {
            $merged = $this->revenueCat->plusFor($mergedId);
            $plus = $merged->lastsLongerThan($plus) ? $merged : $plus;
        }

        ($this->mirrorPlus)($viewer, $plus);

        return $viewer;
    }
}
