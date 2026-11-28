<?php

declare(strict_types=1);

namespace App\Domain\Plus;

use App\Integrations\RevenueCat\PlusEntitlement;
use App\Models\Viewer;
use Carbon\CarbonImmutable;

/**
 * Copies RevenueCat's view of a Viewer's Plus onto the Viewer (ADR 0003). It
 * is the only code that writes the `plus_*` columns.
 */
final class MirrorPlus
{
    /**
     * Mirrors what RevenueCat says, unless the Viewer already mirrors a later
     * answer: webhook retries can arrive after newer events, and after a
     * refresh from the REST API.
     */
    public function __invoke(Viewer $viewer, PlusEntitlement $plus): void
    {
        if ($viewer->plus_synced_at?->isAfter($plus->asOf->startOfSecond()) ?? false) {
            return;
        }

        $this->write($viewer, $plus);
    }

    /**
     * Mirrors this Plus only if it lasts longer than the Viewer's. When two
     * Viewers become one person, each mirror is RevenueCat's word about a
     * different App User ID, so neither is newer than the other.
     */
    public function keepLonger(Viewer $viewer, PlusEntitlement $plus): void
    {
        if ($plus->lastsLongerThan(self::mirroredOn($viewer))) {
            $this->write($viewer, $plus);
        }
    }

    /** What a Viewer mirrors now, as of when it was last mirrored. */
    public static function mirroredOn(Viewer $viewer): PlusEntitlement
    {
        return new PlusEntitlement(
            $viewer->plus_expires_at,
            $viewer->plus_product_id,
            $viewer->plus_will_renew,
            $viewer->plus_synced_at ?? CarbonImmutable::createFromTimestamp(0),
        );
    }

    private function write(Viewer $viewer, PlusEntitlement $plus): void
    {
        // RevenueCat is the only source of these, so they aren't mass assignable.
        $viewer->forceFill([
            'plus_expires_at' => $plus->expiresAt,
            'plus_product_id' => $plus->productId,
            'plus_will_renew' => $plus->willRenew,
            'plus_synced_at' => $plus->asOf,
        ])->save();
    }
}
