<?php

declare(strict_types=1);

namespace App\Domain\Partners;

use App\Models\Partner;

/**
 * What the paywalls of one Partner's Series sold in a `RevenueReport`, and the
 * Partner's share of it. `partner` is null for everything no Partner makes.
 */
final readonly class PartnerTotal
{
    public function __construct(
        public ?Partner $partner,
        public int $subscriptionsStarted,
        public Usd $grossRevenue,
        /** Null when there is no Partner. */
        public ?Usd $partnerShare,
    ) {}

    public function name(): string
    {
        return $this->partner === null ? 'No Partner' : $this->partner->name;
    }
}
