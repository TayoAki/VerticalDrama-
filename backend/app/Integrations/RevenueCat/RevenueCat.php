<?php

declare(strict_types=1);

namespace App\Integrations\RevenueCat;

/**
 * RevenueCat's REST API, the source of truth for Plus (ADR 0003).
 * `HttpRevenueCat` talks to RevenueCat; tests use `FakeRevenueCat`.
 */
interface RevenueCat
{
    /**
     * The customer's Plus entitlement right now. The app user id is a
     * Viewer's UUID.
     *
     * @throws RevenueCatUnavailable when RevenueCat can't answer
     */
    public function plusFor(string $appUserId): PlusEntitlement;
}
