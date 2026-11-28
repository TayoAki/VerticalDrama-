<?php

declare(strict_types=1);

namespace App\Integrations\RevenueCat;

use Carbon\CarbonImmutable;

/**
 * One event from RevenueCat's webhook, with the fields Headcanon reads
 * (https://www.revenuecat.com/docs/integrations/webhooks/event-types-and-fields).
 */
final readonly class WebhookEvent
{
    /**
     * @param  list<string>  $appUserIds  every App User ID the customer is known by, the last-seen one first
     * @param  list<string>  $entitlementIds
     * @param  list<string>  $transferredFrom
     * @param  list<string>  $transferredTo
     * @param  array<string, mixed>  $payload  the event as RevenueCat sent it
     */
    public function __construct(
        /** Stays the same when RevenueCat delivers the event again. */
        public string $id,
        /** As RevenueCat sent it, which may be a type Headcanon doesn't act on (`knownType()`). */
        public string $type,
        public array $appUserIds,
        public array $entitlementIds,
        public ?string $productId,
        public ?CarbonImmutable $expiresAt,
        /** Only on BILLING_ISSUE: access lasts until then while the store retries the charge. */
        public ?CarbonImmutable $gracePeriodExpiresAt,
        /** In USD; negative for a refund, null when RevenueCat doesn't know it. */
        public ?float $priceInUsd,
        /** The `paywall_series` subscriber attribute: the id of the Series whose paywall sold Plus. */
        public ?string $paywallSeries,
        public ?Environment $environment,
        public array $transferredFrom,
        public array $transferredTo,
        /** When RevenueCat generated the event, on RevenueCat's clock. */
        public CarbonImmutable $occurredAt,
        public array $payload,
    ) {}

    /** The event's type, if it is one Headcanon acts on. */
    public function knownType(): ?EventType
    {
        return EventType::tryFrom($this->type);
    }
}
