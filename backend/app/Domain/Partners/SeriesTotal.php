<?php

declare(strict_types=1);

namespace App\Domain\Partners;

use App\Models\Partner;
use App\Models\Series;

/**
 * What one Series' paywall sold in a `RevenueReport`. `series` is null for the
 * sales whose `paywall_series` RevenueCat didn't report.
 */
final readonly class SeriesTotal
{
    public function __construct(
        public ?Series $series,
        public int $subscriptionsStarted,
        public Usd $grossRevenue,
        /** Null when no Partner makes the Series. */
        public ?Usd $partnerShare,
    ) {}

    public function title(): string
    {
        return $this->series === null ? 'No Series recorded' : $this->series->title;
    }

    public function partner(): ?Partner
    {
        return $this->series?->partner;
    }
}
