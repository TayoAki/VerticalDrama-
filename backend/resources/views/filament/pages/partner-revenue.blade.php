@php
    use App\Domain\Partners\RevenueReportCsv;

    /** @var \App\Domain\Partners\RevenueReport|null $report */
    $report = $this->report;
    $range = $report === null ? null : $report->firstDay->format('j M Y').' to '.$report->lastDay->format('j M Y');
@endphp

<x-filament-panels::page>
    {{ $this->form }}

    @if ($report === null)
        <x-filament::section>
            Pick a start date on or before the end date.
        </x-filament::section>
    @elseif ($report->isEmpty())
        <x-filament::section>
            No Plus was sold from {{ $range }}.
        </x-filament::section>
    @else
        <x-filament::section
            heading="By Partner"
            description="Plus sold from {{ $range }}: whole days in UTC, by when RevenueCat logged each event. Production purchases only; renewals and refunds count for the Series whose paywall made the sale. Each Partner’s share is its revenue share of its Series’ gross revenue, rounded to the cent once, on its total. Pay these figures."
        >
            <div class="fi-ta-ctn">
                <div class="fi-ta-content-ctn">
                    <table class="fi-ta-table" aria-label="Revenue by Partner">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell fi-wrapped">Partner</th>
                                <th class="fi-ta-header-cell fi-wrapped">Handle</th>
                                <th class="fi-ta-header-cell fi-wrapped fi-align-end">Revenue share</th>
                                <th class="fi-ta-header-cell fi-wrapped fi-align-end">Subscriptions started</th>
                                <th class="fi-ta-header-cell fi-wrapped fi-align-end">{{ RevenueReportCsv::GROSS_REVENUE }}</th>
                                <th class="fi-ta-header-cell fi-wrapped fi-align-end">Partner share (USD)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report->partners as $line)
                                <tr class="fi-ta-row">
                                    <td class="fi-ta-cell"><div class="fi-ta-text"><span class="fi-ta-text-item fi-size-sm">{{ $line->name() }}</span></div></td>
                                    <td class="fi-ta-cell"><div class="fi-ta-text"><span class="fi-ta-text-item fi-size-sm">{{ $line->partner?->handle ?? '—' }}</span></div></td>
                                    <td class="fi-ta-cell"><div class="fi-ta-text fi-align-end"><span class="fi-ta-text-item fi-size-sm">{{ $line->partner?->revenueShareLabel() ?? '—' }}</span></div></td>
                                    <td class="fi-ta-cell"><div class="fi-ta-text fi-align-end"><span class="fi-ta-text-item fi-size-sm">{{ number_format($line->subscriptionsStarted) }}</span></div></td>
                                    <td class="fi-ta-cell"><div class="fi-ta-text fi-align-end"><span class="fi-ta-text-item fi-size-sm">{{ $line->grossRevenue->display() }}</span></div></td>
                                    <td class="fi-ta-cell"><div class="fi-ta-text fi-align-end"><span class="fi-ta-text-item fi-size-sm">{{ $line->partnerShare?->display() ?? '—' }}</span></div></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="fi-ta-row">
                                <td class="fi-ta-cell"><div class="fi-ta-text"><span class="fi-ta-text-item fi-size-sm fi-font-semibold">Total</span></div></td>
                                <td class="fi-ta-cell"></td>
                                <td class="fi-ta-cell"></td>
                                <td class="fi-ta-cell"><div class="fi-ta-text fi-align-end"><span class="fi-ta-text-item fi-size-sm fi-font-semibold">{{ number_format($report->subscriptionsStarted) }}</span></div></td>
                                <td class="fi-ta-cell"><div class="fi-ta-text fi-align-end"><span class="fi-ta-text-item fi-size-sm fi-font-semibold">{{ $report->grossRevenue->display() }}</span></div></td>
                                <td class="fi-ta-cell"><div class="fi-ta-text fi-align-end"><span class="fi-ta-text-item fi-size-sm fi-font-semibold">{{ $report->partnerShares->display() }}</span></div></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section
            heading="By Series"
            description="Each Series’ share is worked out on its own gross revenue, so a Partner’s Series can add up to a cent more or less than the Partner’s share. Gross revenue is what Viewers paid in USD, as RevenueCat reports it, before the App Store’s and Google Play’s fees and taxes."
        >
            <div class="fi-ta-ctn">
                <div class="fi-ta-content-ctn">
                    <table class="fi-ta-table" aria-label="Revenue by Series">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell fi-wrapped">Series</th>
                                <th class="fi-ta-header-cell fi-wrapped">Partner</th>
                                <th class="fi-ta-header-cell fi-wrapped fi-align-end">Revenue share</th>
                                <th class="fi-ta-header-cell fi-wrapped fi-align-end">Subscriptions started</th>
                                <th class="fi-ta-header-cell fi-wrapped fi-align-end">{{ RevenueReportCsv::GROSS_REVENUE }}</th>
                                <th class="fi-ta-header-cell fi-wrapped fi-align-end">Partner share (USD)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report->series as $line)
                                <tr class="fi-ta-row">
                                    <td class="fi-ta-cell"><div class="fi-ta-text"><span class="fi-ta-text-item fi-size-sm">{{ $line->title() }}</span></div></td>
                                    <td class="fi-ta-cell"><div class="fi-ta-text"><span class="fi-ta-text-item fi-size-sm">{{ $line->partner()?->name ?? '—' }}</span></div></td>
                                    <td class="fi-ta-cell"><div class="fi-ta-text fi-align-end"><span class="fi-ta-text-item fi-size-sm">{{ $line->partner()?->revenueShareLabel() ?? '—' }}</span></div></td>
                                    <td class="fi-ta-cell"><div class="fi-ta-text fi-align-end"><span class="fi-ta-text-item fi-size-sm">{{ number_format($line->subscriptionsStarted) }}</span></div></td>
                                    <td class="fi-ta-cell"><div class="fi-ta-text fi-align-end"><span class="fi-ta-text-item fi-size-sm">{{ $line->grossRevenue->display() }}</span></div></td>
                                    <td class="fi-ta-cell"><div class="fi-ta-text fi-align-end"><span class="fi-ta-text-item fi-size-sm">{{ $line->partnerShare?->display() ?? '—' }}</span></div></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="fi-ta-row">
                                <td class="fi-ta-cell"><div class="fi-ta-text"><span class="fi-ta-text-item fi-size-sm fi-font-semibold">Total</span></div></td>
                                <td class="fi-ta-cell"></td>
                                <td class="fi-ta-cell"></td>
                                <td class="fi-ta-cell"><div class="fi-ta-text fi-align-end"><span class="fi-ta-text-item fi-size-sm fi-font-semibold">{{ number_format($report->subscriptionsStarted) }}</span></div></td>
                                <td class="fi-ta-cell"><div class="fi-ta-text fi-align-end"><span class="fi-ta-text-item fi-size-sm fi-font-semibold">{{ $report->grossRevenue->display() }}</span></div></td>
                                <td class="fi-ta-cell"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
