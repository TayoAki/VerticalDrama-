<?php

declare(strict_types=1);

namespace App\Domain\Partners;

use App\Integrations\RevenueCat\Environment;
use App\Integrations\RevenueCat\EventType;
use App\Models\Partner;
use App\Models\PlusEvent;
use App\Models\Series;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * The Partner revenue report: for a run of whole days, the Plus each Series'
 * paywall sold, and each Partner's share of what its Series sold. The CMS page
 * and its CSV export both read it.
 *
 * It sums `plus_events`, the log of RevenueCat's webhook (ADR 0003):
 * - Only PRODUCTION events count. Sandbox purchases (TestFlight, App Review)
 *   earn nothing.
 * - Days are UTC days, and an event falls on the day of its `occurred_at`:
 *   RevenueCat's `event_timestamp_ms`, when RevenueCat logged the event.
 * - A subscription started is an INITIAL_PURCHASE event.
 * - Revenue is the sum of the events' `price_in_usd`. RevenueCat puts the price
 *   on purchases and renewals, a negative one on refunds (a CANCELLATION) and 0
 *   on everything else. It is gross: before the store's commission and taxes.
 * - Each event counts for its `paywall_series_id`, the Series whose paywall sold
 *   the subscription. RevenueCat sends that attribute with renewals and refunds
 *   too, so they count for the Series that made the sale.
 * - A Series counts for the Partner it has now, at that Partner's revenue
 *   share now.
 *
 * Money is summed exactly, in ten-thousandths of a dollar (the precision of
 * `price_in_usd`), and each figure is rounded to the cent once, from its own
 * exact total, half away from zero. A Partner's share is therefore worked out
 * on all its Series' revenue together, and can be a cent off the sum of its
 * Series' shares. The Partner's figure is the one to pay.
 */
final readonly class RevenueReport
{
    /** A cent is 100 ten-thousandths of a dollar. */
    private const int UNITS_PER_CENT = 100;

    /**
     * @param  list<PartnerTotal>  $partners  by name, then everything no Partner makes
     * @param  list<SeriesTotal>  $series  by title, then the sales with no Series recorded
     */
    private function __construct(
        public CarbonImmutable $firstDay,
        public CarbonImmutable $lastDay,
        public array $partners,
        public array $series,
        public int $subscriptionsStarted,
        public Usd $grossRevenue,
        /** What all the Partners earned: the sum of their shares. */
        public Usd $partnerShares,
    ) {}

    /**
     * From the start of `$firstDay` to the end of `$lastDay`, both taken as
     * calendar days in UTC.
     */
    public static function forDays(CarbonImmutable $firstDay, CarbonImmutable $lastDay): self
    {
        $firstDay = CarbonImmutable::parse($firstDay->toDateString(), 'UTC');
        $lastDay = CarbonImmutable::parse($lastDay->toDateString(), 'UTC');

        $totals = PlusEvent::query()
            ->toBase()
            ->select('paywall_series_id')
            ->selectRaw('count(case when type = ? then 1 end) as subscriptions_started', [EventType::InitialPurchase->value])
            // Each price becomes whole ten-thousandths before the sum, so SQLite's floats never add up.
            ->selectRaw('sum(cast(round(coalesce(price_in_usd, 0) * 10000) as bigint)) as gross_revenue')
            ->where('environment', Environment::Production->value)
            ->where('occurred_at', '>=', $firstDay)
            ->where('occurred_at', '<', $lastDay->addDay())
            ->groupBy('paywall_series_id')
            ->get();

        $series = Series::query()
            ->with('partner')
            ->whereKey($totals->pluck('paywall_series_id')->filter()->all())
            ->get()
            ->keyBy('id');

        /** @var list<array{series: ?Series, subscriptions: int, gross: int}> $rows */
        $rows = $totals
            ->map(fn (object $row) => [
                'series' => $series->get($row->paywall_series_id),
                'subscriptions' => (int) $row->subscriptions_started,
                'gross' => (int) $row->gross_revenue,
            ])
            ->sort(fn (array $a, array $b) => self::sortKey($a['series']?->title) <=> self::sortKey($b['series']?->title))
            ->values()
            ->all();

        $partners = collect($rows)
            ->groupBy(fn (array $row) => $row['series']?->partner_id ?? 0)
            ->map(function ($group) {
                $partner = $group->first()['series']?->partner;
                $gross = $group->sum('gross');

                return new PartnerTotal(
                    partner: $partner,
                    subscriptionsStarted: $group->sum('subscriptions'),
                    grossRevenue: Usd::rounded($gross, self::UNITS_PER_CENT),
                    partnerShare: $partner === null ? null : self::share($gross, $partner),
                );
            })
            ->sort(fn (PartnerTotal $a, PartnerTotal $b) => self::sortKey($a->partner?->name) <=> self::sortKey($b->partner?->name))
            ->values()
            ->all();

        return new self(
            firstDay: $firstDay,
            lastDay: $lastDay,
            partners: $partners,
            series: array_map(fn (array $row) => new SeriesTotal(
                series: $row['series'],
                subscriptionsStarted: $row['subscriptions'],
                grossRevenue: Usd::rounded($row['gross'], self::UNITS_PER_CENT),
                partnerShare: $row['series']?->partner === null ? null : self::share($row['gross'], $row['series']->partner),
            ), $rows),
            subscriptionsStarted: array_sum(array_column($rows, 'subscriptions')),
            grossRevenue: Usd::rounded(array_sum(array_column($rows, 'gross')), self::UNITS_PER_CENT),
            partnerShares: array_reduce(
                $partners,
                fn (Usd $sum, PartnerTotal $line) => $line->partnerShare === null ? $sum : $sum->plus($line->partnerShare),
                Usd::ofCents(0),
            ),
        );
    }

    public function isEmpty(): bool
    {
        return $this->series === [];
    }

    /**
     * The Partner's revenue share of an exact amount: ten-thousandths of a
     * dollar times hundredths of a percent, so a cent is 1,000,000 units.
     */
    private static function share(int $gross, Partner $partner): Usd
    {
        return Usd::rounded($gross * $partner->revenueShareBasisPoints(), self::UNITS_PER_CENT * 10_000);
    }

    /**
     * Sorts by name, ignoring case, with the row for no Series or no Partner last.
     *
     * @return array{bool, string}
     */
    private static function sortKey(?string $name): array
    {
        return [$name === null, Str::lower($name ?? '')];
    }
}
