<?php

declare(strict_types=1);

namespace App\Domain\Plus;

use App\Integrations\RevenueCat\PlusEntitlement;
use App\Models\Viewer;

/**
 * Copies RevenueCat's view of a Viewer's Plus onto the Viewer (ADR 0003),
 * unless the Viewer already mirrors a later one: webhook retries can arrive
 * after newer events, and after a refresh from the REST API.
 */
final class MirrorPlus
{
    public function __invoke(Viewer $viewer, PlusEntitlement $plus): void
    {
        if ($viewer->plus_synced_at?->isAfter($plus->asOf->startOfSecond()) ?? false) {
            return;
        }

        // RevenueCat is the only writer of these, so they aren't mass assignable.
        $viewer->forceFill([
            'plus_expires_at' => $plus->expiresAt,
            'plus_product_id' => $plus->productId,
            'plus_will_renew' => $plus->willRenew,
            'plus_synced_at' => $plus->asOf,
        ])->save();
    }
}
