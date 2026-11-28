# 11: Partners and the revenue report

**What to build:** Staff manage Partners (name, handle, revenue share) and assign them to Series. A CMS report shows, per Series and per Partner, Plus subscriptions started from that Series' paywall, revenue in USD from `plus_events`, and the Partner's share, for a chosen date range, with CSV export.

**Blocked by:** 05

**Status:** done

- [x] Filament Partners resource; Series form Partner select
- [x] Revenue report page (date range, per Series and per Partner totals, share amount, CSV export) reading `plus_events`
- [x] Livewire test: given fixture `plus_events`, the report shows the expected totals and Partner share

## Comments

### Done, and how it was checked

- Backend: 302 Pest tests (1241 assertions) after merging 07, with Pint clean. 20 are new, counting dataset rows: Partners and the Series form 13 (`tests/Feature/Admin/PartnersTest.php`) and the revenue report 7 (`tests/Feature/Admin/PartnerRevenueTest.php`). The main report test uses one month of fixture `plus_events` with a sandbox purchase, a renewal, a refund, an unsubscribe and an expiry at $0, events one second either side of the range, a Series with no Partner and a sale with no `paywall_series`. It checks every cell of both tables, and a second test checks both CSVs cell by cell.
- 18 mutations each fail a test: dropping the PRODUCTION filter, `>` at the first second, `<=` at the end, counting every event as a subscription started, a Partner's share summed from its Series' rounded shares, rounding half up instead of away from zero, `>` instead of `>=` at the half cent, cents instead of ten-thousandths, grouping Partners by Series, no default month, the CSV actions not disabled, a reversed range accepted, and on Partners: no `decimal:0,2`, no minimum, no maximum, not required, the share label untrimmed, and no Series count.
- The whole suite also passed on a real Postgres 16, before and after the merge. The local server lets root run `runuser -u postgres -- psql`, so I made a scratch role and database, ran with `DB_CONNECTION=pgsql DB_HOST=127.0.0.1 …`, then dropped both.
- I looked at headless Chrome screenshots of the report and the Partners list with seeded data. The header cells needed Filament's `fi-wrapped` class, because without it the long headers pushed the last column out of view.
- Mobile is untouched. Typecheck and lint are clean, and all 120 Jest tests pass.

### Decisions and deviations

- **Partners:** the `partners` table is still 02's: `revenue_share_percent` is `decimal(5,2)`, cast to a string such as `"12.50"`, so the share is never a float. The form requires it and accepts 0 to 100 with at most two decimals (`numeric`, `min`, `max`, `decimal:0,2`). `handle` is optional. `Partner` gained `series()`, `revenueShareBasisPoints()` (12.50% is 1250) and `revenueShareLabel()` ("12.5%"). **There is no Delete:** the report credits each Series to its current Partner, so deleting one would quietly move its past revenue to "No Partner".
- **Series form:** a new "Partner" section at the end, with a searchable select of Partners by name and the placeholder "None: Headcanon makes it". `SaveSeries` already saves `partner_id`, so nothing else changed. `SeriesDetail.partner_name` shows it in the API, and the tests check it there. The mobile app doesn't display it yet.
- **The page** is `App\Filament\Pages\PartnerRevenue` at `/admin/partner-revenue`, titled "Partner revenue". It has From and To date pickers and opens on this month so far, in UTC. "By Partner" and "By Series" each end in a Total row. The header actions are "Partners CSV" and "Series CSV". They are disabled, and the page says "Pick a start date on or before the end date.", when the range is reversed. With no sales it says "No Plus was sold from … to …". The tables are hand-written Blade with Filament's table classes (`resources/views/filament/pages/partner-revenue.blade.php`), not a Filament Table, because they are two aggregated, non-Eloquent tables on one page. Each table has an `aria-label` ("Revenue by Partner", "Revenue by Series").
- **The query** is `App\Domain\Partners\RevenueReport::forDays($firstDay, $lastDay)`, which returns `PartnerTotal` and `SeriesTotal` rows, the totals and `Usd` amounts. `RevenueReportCsv` writes both files from it. Its rules:
  - Only `environment = 'PRODUCTION'` counts, so a row with no environment is left out too.
  - **Dates are UTC calendar days on `plus_events.occurred_at`**, which is RevenueCat's `event_timestamp_ms`: from 00:00:00 on the first day to just before 00:00:00 after the last day. It is not `purchased_at_ms`. RevenueCat's docs say Apple may charge a renewal up to 24 hours before its period, so a few events near the edges of a range can land on a different day than in RevenueCat's charts.
  - A subscription started is an INITIAL_PURCHASE row. A refunded one still counts as started.
  - Revenue is the sum of `price_in_usd` over every event type. I checked RevenueCat's sample events: INITIAL_PURCHASE, RENEWAL and NON_RENEWING_PURCHASE carry the price, a refund CANCELLATION carries it negative, and an unsubscribe CANCELLATION, UNCANCELLATION, EXPIRATION, BILLING_ISSUE, PRODUCT_CHANGE and SUBSCRIPTION_EXTENDED carry 0. TRANSFER carries none, which counts as 0.
  - Each event counts for its `paywall_series_id`, and each Series for the Partner and share it has **now**. There is no history. If a share or a Series' Partner changes mid-period, earlier ranges are recomputed with the new values, so run payouts before changing either.
  - **Money:** SQL turns each price into whole ten-thousandths of a dollar (`cast(round(coalesce(price_in_usd, 0) * 10000) as bigint)`, the column's own precision) and sums integers, so SQLite's floats never add up. A share is gross × basis points, rounded to the cent **once**, half away from zero, so a refund rounds the same as its sale. Each row is rounded from its own exact total, so **a Partner's share can be a cent off the sum of its Series' shares.** In the fixture, two $8.99 Series at 50% show $4.50 each, but the Partner gets $8.99. The page says to pay the Partner figure, and the Series table and CSV have no share total.
  - The "No Partner" row (Series without a Partner, plus unattributed sales) and the "No Series recorded" row (no `paywall_series_id`) keep the totals equal to all production revenue. Only Series and Partners with events in the range are listed, sorted by name, ignoring case.
- **CSV:** `partner-revenue-{first}-to-{last}.csv` and `series-revenue-{first}-to-{last}.csv`, `text/csv; charset=UTF-8`, with no BOM. Amounts are plain decimals ("17.98", "-8.99"), the share is the stored value ("12.50"), and cells the page shows as "—" are empty. The gross column is "Gross revenue (USD, before store fees)" on the page and in both files (`RevenueReportCsv::GROSS_REVENUE`).
- `PlusEvent` gained `HasFactory`, and `PlusEventFactory` makes a production $8.99 INITIAL_PURCHASE, with a `sandbox()` state. Attribute it with `for($series, 'paywallSeries')`.
- `docs/deploy.md`: the RevenueCat section now describes what the report sums, and Smoke test gained a "Partners (11)" list.

### Open business question

- **Is the Partner's share calculated on gross or net revenue?** The spec doesn't say. The share is computed on RevenueCat's USD `price`, which is gross: what the Viewer paid, before Apple's and Google's commission (15–30%) and taxes. The column is labelled "Gross revenue (USD, before store fees)" on the page and in the CSV. If the deal is on net, every event's `payload` already holds RevenueCat's estimated `tax_percentage` and `commission_percentage`, so `RevenueReport` could compute net per event without new data. Note that RevenueCat calls these estimates.

### For later tickets

- **Payouts** (out of scope for v1): freeze each Partner's share, and each Series' Partner, per payout period. The report recomputes with today's values.
- **Flow 23** also mentions "report views" per Partner. This ticket doesn't cover them.
- A Viewer who lets Plus lapse and subscribes again arrives from RevenueCat as a RENEWAL, so the revenue counts but no new subscription started does. The revenue goes to whichever Series' paywall last set `paywall_series`.
- **Testing:** `PartnerRevenueTest` defines the global helpers `revenueCatLogged()`, `decemberSales()`, `revenueTable()` and `downloadedCsv()`, and `PartnersTest` defines `partnerNameViewersSee()`, so don't reuse those names. `revenueTable($page, 'Revenue by Partner')` reads a rendered table by its `aria-label` with `DOMDocument`, and suits any CMS page that renders a table. `downloadedCsv($page)` decodes Livewire's download effect after `callAction`.
