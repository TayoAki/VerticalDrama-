<?php

declare(strict_types=1);

namespace App\Integrations\RevenueCat;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * An in-memory RevenueCat project for tests. Customers have no Plus until
 * `givePlus()`; `goDown()` makes every later lookup fail, until `comeBackUp()`.
 */
final class FakeRevenueCat implements RevenueCat
{
    /** @var array<string, PlusEntitlement> */
    private array $customers = [];

    /** @var list<string> */
    private array $lookups = [];

    private bool $down = false;

    public function givePlus(string $appUserId, CarbonInterface $expiresAt, bool $willRenew = true, string $productId = 'headcanon_plus_weekly'): void
    {
        $this->customers[$appUserId] = new PlusEntitlement(
            CarbonImmutable::instance($expiresAt),
            $productId,
            $willRenew,
            CarbonImmutable::now(),
        );
    }

    /** Makes every later lookup fail, as an outage or a revoked secret key would. */
    public function goDown(): void
    {
        $this->down = true;
    }

    /** Ends an outage `goDown()` started. */
    public function comeBackUp(): void
    {
        $this->down = false;
    }

    public function plusFor(string $appUserId): PlusEntitlement
    {
        if ($this->down) {
            throw new RevenueCatUnavailable('RevenueCat is down.');
        }
        $this->lookups[] = $appUserId;
        $plus = $this->customers[$appUserId] ?? null;

        // Answers as of now, as RevenueCat's request_date would.
        return $plus === null
            ? PlusEntitlement::none(CarbonImmutable::now())
            : new PlusEntitlement($plus->expiresAt, $plus->productId, $plus->willRenew, CarbonImmutable::now());
    }

    /**
     * The app user ids looked up so far, in order.
     *
     * @return list<string>
     */
    public function lookups(): array
    {
        return $this->lookups;
    }
}
