<?php

declare(strict_types=1);

namespace App\Domain\Partners;

/**
 * A `RevenueReport` as CSV for payouts, one file per table. Amounts are plain
 * decimals in USD ("17.98", "-8.99") and the revenue share is the stored
 * percentage ("12.50"), so spreadsheets read them as numbers.
 */
final class RevenueReportCsv
{
    /** RevenueCat's USD prices are what the Viewer paid, before the store's commission and taxes. */
    public const string GROSS_REVENUE = 'Gross revenue (USD, before store fees)';

    public static function partnersFilename(RevenueReport $report): string
    {
        return "partner-revenue-{$report->firstDay->toDateString()}-to-{$report->lastDay->toDateString()}.csv";
    }

    public static function seriesFilename(RevenueReport $report): string
    {
        return "series-revenue-{$report->firstDay->toDateString()}-to-{$report->lastDay->toDateString()}.csv";
    }

    public static function partners(RevenueReport $report): string
    {
        $rows = [['Partner', 'Handle', 'Revenue share (%)', 'Subscriptions started', self::GROSS_REVENUE, 'Partner share (USD)']];
        foreach ($report->partners as $line) {
            $rows[] = [
                $line->name(),
                $line->partner?->handle ?? '',
                $line->partner?->revenue_share_percent ?? '',
                $line->subscriptionsStarted,
                $line->grossRevenue->decimal(),
                $line->partnerShare?->decimal() ?? '',
            ];
        }
        $rows[] = ['Total', '', '', $report->subscriptionsStarted, $report->grossRevenue->decimal(), $report->partnerShares->decimal()];

        return self::csv($rows);
    }

    public static function series(RevenueReport $report): string
    {
        $rows = [['Series', 'Partner', 'Revenue share (%)', 'Subscriptions started', self::GROSS_REVENUE, 'Partner share (USD)']];
        foreach ($report->series as $line) {
            $rows[] = [
                $line->title(),
                $line->partner()?->name ?? '',
                $line->partner()?->revenue_share_percent ?? '',
                $line->subscriptionsStarted,
                $line->grossRevenue->decimal(),
                $line->partnerShare?->decimal() ?? '',
            ];
        }
        // Partners are paid from the Partners file, so the Series' shares have no total.
        $rows[] = ['Total', '', '', $report->subscriptionsStarted, $report->grossRevenue->decimal(), ''];

        return self::csv($rows);
    }

    /**
     * @param  list<list<string|int>>  $rows
     */
    private static function csv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($handle, $row, escape: '');
        }
        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}
