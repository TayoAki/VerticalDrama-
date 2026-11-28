<?php

declare(strict_types=1);

namespace App\Integrations\RevenueCat;

use Carbon\CarbonImmutable;

/**
 * What RevenueCat says about one customer's Plus entitlement at a moment.
 */
final readonly class PlusEntitlement
{
    public function __construct(
        /** When access ends (or ended); null when the customer never had Plus. */
        public ?CarbonImmutable $expiresAt,
        /** The store product that grants it. */
        public ?string $productId,
        /** Whether the subscription renews when the current period ends. */
        public bool $willRenew,
        /** When this was true, on RevenueCat's clock. */
        public CarbonImmutable $asOf,
    ) {}

    public static function none(CarbonImmutable $asOf): self
    {
        return new self(null, null, false, $asOf);
    }

    /**
     * Whether this Plus gives access for longer than another: it has an
     * expiry, and the other has none or an earlier one.
     */
    public function lastsLongerThan(self $other): bool
    {
        return $this->expiresAt !== null && ($other->expiresAt === null || $this->expiresAt->isAfter($other->expiresAt));
    }
}
