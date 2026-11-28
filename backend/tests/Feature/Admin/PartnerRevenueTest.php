<?php

declare(strict_types=1);

use App\Filament\Pages\PartnerRevenue;
use App\Models\Partner;
use App\Models\PlusEvent;
use App\Models\Series;
use App\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
 * The Partner revenue page: for whole days in UTC, the Plus subscriptions each
 * Series' paywall started, the revenue RevenueCat reported for them in USD,
 * and each Partner's share, on the page and as CSV. The rows come from
 * `plus_events`, the log of RevenueCat's webhook.
 */

beforeEach(function () {
    // Nothing here uploads files, so the clock can be frozen.
    $this->travelTo('2027-01-15 12:00:00');
    $this->actingAs(User::factory()->create());
});

/**
 * Logs a RevenueCat event, as the webhook does, for the Series whose paywall
 * sold the subscription (or for none).
 */
function revenueCatLogged(?Series $series, string $type, string $priceInUsd, string $occurredAt, string $environment = 'PRODUCTION'): void
{
    PlusEvent::factory()->create([
        'type' => $type,
        'price_in_usd' => $priceInUsd,
        'paywall_series_id' => $series?->id,
        'occurred_at' => $occurredAt,
        'environment' => $environment,
    ]);
}

/**
 * December 2026's Plus sales, with the events that must not count around them.
 */
function decemberSales(): void
{
    $hogwarts = Partner::factory()->create(['name' => 'Hogwarts After Dark', 'handle' => '@hogwartsafterdark', 'revenue_share_percent' => '50']);
    $winchester = Partner::factory()->create(['name' => 'Winchester Tapes', 'handle' => '@winchestertapes', 'revenue_share_percent' => '12.5']);
    $missMalfoid = Series::factory()->for($hogwarts)->create(['title' => 'Miss Malfoid']);
    $eighthYear = Series::factory()->for($hogwarts)->create(['title' => 'The Eighth Year']);
    $familyBusiness = Series::factory()->for($winchester)->create(['title' => 'Family Business']);
    $reichenbach = Series::factory()->create(['title' => 'The Reichenbach Lie']);

    // Miss Malfoid sells one subscription in the first second of December. It
    // renews, the renewal is refunded, and it is cancelled and expires.
    revenueCatLogged($missMalfoid, 'INITIAL_PURCHASE', '8.99', '2026-12-01 00:00:00');
    revenueCatLogged($missMalfoid, 'RENEWAL', '8.99', '2026-12-08 00:00:05');
    revenueCatLogged($missMalfoid, 'CANCELLATION', '-8.99', '2026-12-09 10:00:00');
    revenueCatLogged($missMalfoid, 'CANCELLATION', '0', '2026-12-10 10:00:00');
    revenueCatLogged($missMalfoid, 'EXPIRATION', '0', '2026-12-15 00:00:05');
    // App Review buys in the sandbox, and one sale falls the second before December.
    revenueCatLogged($missMalfoid, 'INITIAL_PURCHASE', '8.99', '2026-12-02 09:00:00', environment: 'SANDBOX');
    revenueCatLogged($missMalfoid, 'INITIAL_PURCHASE', '8.99', '2026-11-30 23:59:59');

    // The Eighth Year sells one in the last second of December, which renews in January.
    revenueCatLogged($eighthYear, 'INITIAL_PURCHASE', '8.99', '2026-12-31 23:59:59');
    revenueCatLogged($eighthYear, 'RENEWAL', '8.99', '2027-01-01 00:00:00');

    // Family Business sells one, which renews once.
    revenueCatLogged($familyBusiness, 'INITIAL_PURCHASE', '8.99', '2026-12-05 18:30:00');
    revenueCatLogged($familyBusiness, 'RENEWAL', '8.99', '2026-12-12 18:30:00');

    // No Partner makes The Reichenbach Lie, and one sale has no `paywall_series`.
    revenueCatLogged($reichenbach, 'INITIAL_PURCHASE', '8.99', '2026-12-07 08:00:00');
    revenueCatLogged(null, 'INITIAL_PURCHASE', '8.99', '2026-12-20 20:00:00');
}

/**
 * A table on the page, row by row, as Staff read it.
 *
 * @return list<list<string>>
 */
function revenueTable(Testable $page, string $name): array
{
    $document = new DOMDocument;
    $document->loadHTML('<?xml encoding="utf-8"?>'.$page->html(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $rows = (new DOMXPath($document))->query("//table[@aria-label='{$name}']//tr");

    return collect($rows)
        ->map(fn (DOMElement $row) => collect($row->childNodes)
            ->filter(fn (DOMNode $cell) => $cell instanceof DOMElement)
            ->map(fn (DOMElement $cell) => trim((string) preg_replace('/\s+/u', ' ', $cell->textContent)))
            ->values()
            ->all())
        ->all();
}

/**
 * The CSV the last action downloaded, row by row.
 *
 * @return list<list<string>>
 */
function downloadedCsv(Testable $page): array
{
    $csv = base64_decode($page->effects['download']['content']);

    return array_map(fn (string $line) => str_getcsv($line, escape: ''), explode("\n", rtrim($csv, "\n")));
}

it('totals the Plus each Partner’s and each Series’ paywall sold on the chosen days', function () {
    decemberSales();

    $page = Livewire::test(PartnerRevenue::class)
        ->fillForm(['first_day' => '2026-12-01', 'last_day' => '2026-12-31']);

    // Renewals and refunds count for the Series that sold the subscription.
    // Hogwarts After Dark gets 50% of $17.98, which is $8.99: its share is
    // rounded once, on its own total, so it isn't the $9.00 of its Series' rows.
    expect(revenueTable($page, 'Revenue by Partner'))->toBe([
        ['Partner', 'Handle', 'Revenue share', 'Subscriptions started', 'Gross revenue (USD, before store fees)', 'Partner share (USD)'],
        ['Hogwarts After Dark', '@hogwartsafterdark', '50%', '2', '$17.98', '$8.99'],
        ['Winchester Tapes', '@winchestertapes', '12.5%', '1', '$17.98', '$2.25'],
        ['No Partner', '—', '—', '2', '$17.98', '—'],
        ['Total', '', '', '5', '$53.94', '$11.24'],
    ])->and(revenueTable($page, 'Revenue by Series'))->toBe([
        ['Series', 'Partner', 'Revenue share', 'Subscriptions started', 'Gross revenue (USD, before store fees)', 'Partner share (USD)'],
        ['Family Business', 'Winchester Tapes', '12.5%', '1', '$17.98', '$2.25'],
        ['Miss Malfoid', 'Hogwarts After Dark', '50%', '1', '$8.99', '$4.50'],
        ['The Eighth Year', 'Hogwarts After Dark', '50%', '1', '$8.99', '$4.50'],
        ['The Reichenbach Lie', '—', '—', '1', '$8.99', '—'],
        ['No Series recorded', '—', '—', '1', '$8.99', '—'],
        ['Total', '', '', '5', '$53.94', ''],
    ]);
});

it('exports both tables as CSV for payouts', function () {
    decemberSales();

    $page = Livewire::test(PartnerRevenue::class)
        ->fillForm(['first_day' => '2026-12-01', 'last_day' => '2026-12-31']);

    $page->callAction('downloadPartnersCsv')
        ->assertFileDownloaded('partner-revenue-2026-12-01-to-2026-12-31.csv', contentType: 'text/csv; charset=UTF-8');
    expect(downloadedCsv($page))->toBe([
        ['Partner', 'Handle', 'Revenue share (%)', 'Subscriptions started', 'Gross revenue (USD, before store fees)', 'Partner share (USD)'],
        ['Hogwarts After Dark', '@hogwartsafterdark', '50.00', '2', '17.98', '8.99'],
        ['Winchester Tapes', '@winchestertapes', '12.50', '1', '17.98', '2.25'],
        ['No Partner', '', '', '2', '17.98', ''],
        ['Total', '', '', '5', '53.94', '11.24'],
    ]);

    $page->callAction('downloadSeriesCsv')
        ->assertFileDownloaded('series-revenue-2026-12-01-to-2026-12-31.csv', contentType: 'text/csv; charset=UTF-8');
    expect(downloadedCsv($page))->toBe([
        ['Series', 'Partner', 'Revenue share (%)', 'Subscriptions started', 'Gross revenue (USD, before store fees)', 'Partner share (USD)'],
        ['Family Business', 'Winchester Tapes', '12.50', '1', '17.98', '2.25'],
        ['Miss Malfoid', 'Hogwarts After Dark', '50.00', '1', '8.99', '4.50'],
        ['The Eighth Year', 'Hogwarts After Dark', '50.00', '1', '8.99', '4.50'],
        ['The Reichenbach Lie', '', '', '1', '8.99', ''],
        ['No Series recorded', '', '', '1', '8.99', ''],
        ['Total', '', '', '5', '53.94', ''],
    ]);
});

it('opens on this month so far', function () {
    $series = Series::factory()->create(['title' => 'Miss Malfoid']);
    revenueCatLogged($series, 'INITIAL_PURCHASE', '8.99', '2026-12-31 23:59:59');
    revenueCatLogged($series, 'INITIAL_PURCHASE', '8.99', '2027-01-01 00:00:00');
    revenueCatLogged($series, 'RENEWAL', '8.99', '2027-01-15 11:00:00');

    $page = Livewire::test(PartnerRevenue::class)
        ->assertSchemaStateSet(['first_day' => '2027-01-01', 'last_day' => '2027-01-15']);

    expect(revenueTable($page, 'Revenue by Series')[1])
        ->toBe(['Miss Malfoid', '—', '—', '1', '$17.98', '—']);
});

it('shows refunds that outweigh the sales as negative revenue', function () {
    $partner = Partner::factory()->create(['name' => 'Hogwarts After Dark', 'handle' => null, 'revenue_share_percent' => '50']);
    $series = Series::factory()->for($partner)->create(['title' => 'Miss Malfoid']);
    revenueCatLogged($series, 'CANCELLATION', '-8.99', '2026-12-03 10:00:00');

    $page = Livewire::test(PartnerRevenue::class)
        ->fillForm(['first_day' => '2026-12-01', 'last_day' => '2026-12-31']);

    // Half of -$8.99 is -$4.495, which rounds away from zero like a sale would.
    expect(revenueTable($page, 'Revenue by Partner')[1])
        ->toBe(['Hogwarts After Dark', '—', '50%', '0', '-$8.99', '-$4.50']);
});

it('says so when no Plus was sold on the chosen days', function () {
    $series = Series::factory()->create(['title' => 'Miss Malfoid']);
    revenueCatLogged($series, 'INITIAL_PURCHASE', '8.99', '2026-12-02 09:00:00', environment: 'SANDBOX');

    Livewire::test(PartnerRevenue::class)
        ->fillForm(['first_day' => '2026-12-01', 'last_day' => '2026-12-31'])
        ->assertSee('No Plus was sold from 1 Dec 2026 to 31 Dec 2026.')
        ->assertDontSee('Miss Malfoid');
});

it('asks for an end date on or after the start date', function () {
    Livewire::test(PartnerRevenue::class)
        ->fillForm(['first_day' => '2026-12-31', 'last_day' => '2026-12-01'])
        ->assertSee('Pick a start date on or before the end date.')
        ->assertActionDisabled('downloadPartnersCsv')
        ->assertActionDisabled('downloadSeriesCsv');
});

it('is in the CMS for Staff', function () {
    $this->get('/admin/partner-revenue')->assertOk()->assertSee('Partner revenue');
});
