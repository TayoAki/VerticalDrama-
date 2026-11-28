<?php

declare(strict_types=1);

namespace App\Domain\Plus;

use App\Domain\Viewers\MergeChain;
use App\Integrations\RevenueCat\EventType;
use App\Integrations\RevenueCat\PlusEntitlement;
use App\Integrations\RevenueCat\RevenueCatUnavailable;
use App\Integrations\RevenueCat\WebhookEvent;
use App\Models\PlusEvent;
use App\Models\Series;
use App\Models\Viewer;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Logs a RevenueCat webhook event and mirrors it onto the Viewers it is about.
 *
 * RevenueCat may deliver an event more than once, so each is handled once, by
 * its id. Each event that changes Plus carries the subscription's expiry, so
 * the Viewer's `plus_expires_at` takes it, and the event type says whether the
 * subscription will renew:
 * - INITIAL_PURCHASE, RENEWAL, UNCANCELLATION, PRODUCT_CHANGE and
 *   SUBSCRIPTION_EXTENDED: it renews.
 * - CANCELLATION: it won't renew. A refund comes as a CANCELLATION whose
 *   expiry RevenueCat has already moved to the refund, so Plus ends then.
 * - EXPIRATION: it has ended.
 * - BILLING_ISSUE: the store is retrying a failed charge. Plus lasts until the
 *   grace period ends, if the store gives one, and won't renew unless the
 *   charge goes through (which RevenueCat then reports as a RENEWAL).
 * Every other event, and any event about a product that doesn't grant the
 * `plus` entitlement, is logged and leaves Plus as it is.
 *
 * The event is about every Viewer whose UUID is among the customer's App User
 * IDs (the last-seen one, its aliases and the original one), so a purchase made
 * while RevenueCat knew the customer by an anonymous id still finds its Viewer.
 * An id whose Viewer Sign in with Apple merged into another stands for the
 * Viewer it merged into (`MergeChain::survivorOf()`). Such a Viewer has several
 * App User IDs, and the event is about only one of them, so it is refreshed
 * from RevenueCat's REST API (`RefreshPlus`, which keeps the longest Plus of
 * them all) rather than mirrored from the event.
 *
 * A TRANSFER (a restore on a new install moving the purchase to that install's
 * Viewer) names the App User IDs on each side but carries no expiry, so every
 * Viewer on either side is refreshed from RevenueCat's REST API instead.
 */
final class RecordPlusEvent
{
    public function __construct(
        private MirrorPlus $mirrorPlus,
        private RefreshPlus $refreshPlus,
        #[Config('services.revenuecat.entitlement_id')] private string $plusEntitlementId,
    ) {}

    /**
     * @throws RevenueCatUnavailable when a Viewer can't be refreshed; nothing is recorded, so RevenueCat's retry is handled afresh
     */
    public function __invoke(WebhookEvent $event): void
    {
        $type = $event->knownType();
        if ($type === EventType::Test) {
            return;
        }

        DB::transaction(function () use ($event, $type) {
            $viewers = $type === EventType::Transfer
                ? $this->viewers([...$event->transferredTo, ...$event->transferredFrom])
                : $this->viewers($event->appUserIds);

            $logged = PlusEvent::query()->createOrFirst(['event_id' => $event->id], [
                'type' => $event->type,
                'viewer_id' => $viewers->first()?->id,
                'product_id' => $event->productId,
                'price_in_usd' => $event->priceInUsd,
                'paywall_series_id' => $this->paywallSeriesId($event),
                'environment' => $event->environment,
                'occurred_at' => $event->occurredAt,
                'payload' => $event->payload,
            ]);
            if (! $logged->wasRecentlyCreated) {
                return;
            }

            if ($type === EventType::Transfer) {
                $viewers->each(fn (Viewer $viewer) => ($this->refreshPlus)($viewer));

                return;
            }

            $plus = $type !== null && in_array($this->plusEntitlementId, $event->entitlementIds, true) ? self::plusAfter($type, $event) : null;
            if ($plus === null) {
                return;
            }

            foreach ($viewers as $viewer) {
                MergeChain::idsMergedInto($viewer) === []
                    ? ($this->mirrorPlus)($viewer, $plus)
                    : ($this->refreshPlus)($viewer);
            }
        });
    }

    /**
     * The Viewers these App User IDs stand for now, in their order, each once.
     * RevenueCat's anonymous ids (`$RCAnonymousID:…`) are never Viewers, and a
     * deleted account is no one.
     *
     * @param  list<string>  $appUserIds
     * @return Collection<int, Viewer>
     */
    private function viewers(array $appUserIds): Collection
    {
        $uuids = array_values(array_filter($appUserIds, fn (string $id) => Str::isUuid($id)));
        $viewers = Viewer::withTrashed()->whereKey($uuids)->get()->keyBy('id');

        return collect($uuids)
            ->map(fn (string $id) => $viewers->has($id) ? MergeChain::survivorOf($viewers->get($id)) : null)
            ->filter()
            ->unique('id')
            ->values();
    }

    /** What the event says Plus is now, or null if it doesn't change it. */
    private static function plusAfter(EventType $type, WebhookEvent $event): ?PlusEntitlement
    {
        [$expiresAt, $willRenew] = match ($type) {
            EventType::InitialPurchase, EventType::Renewal, EventType::Uncancellation, EventType::ProductChange, EventType::SubscriptionExtended => [$event->expiresAt, true],
            EventType::Cancellation, EventType::Expiration => [$event->expiresAt, false],
            EventType::BillingIssue => [$event->gracePeriodExpiresAt ?? $event->expiresAt, false],
            EventType::Test, EventType::Transfer => [null, null],
        };

        return $willRenew === null ? null : new PlusEntitlement($expiresAt, $event->productId, $willRenew, $event->occurredAt);
    }

    /** The Series the `paywall_series` attribute names, if it names one. */
    private function paywallSeriesId(WebhookEvent $event): ?int
    {
        if ($event->paywallSeries === null || ! ctype_digit($event->paywallSeries)) {
            return null;
        }

        return Series::query()->whereKey((int) $event->paywallSeries)->value('id');
    }
}
