<?php

declare(strict_types=1);

namespace App\Integrations\RevenueCat;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Reads RevenueCat's webhook (https://www.revenuecat.com/docs/integrations/webhooks).
 * It makes no network calls, so tests use it as it is.
 */
final readonly class RevenueCatWebhook
{
    public function __construct(private ?string $authorization) {}

    /**
     * Whether the request carries the Authorization header value set in
     * RevenueCat's dashboard, compared whole. Nothing is authorized until one
     * is configured.
     */
    public function isAuthorized(Request $request): bool
    {
        return filled($this->authorization)
            && hash_equals($this->authorization, (string) $request->header('Authorization'));
    }

    /**
     * The event in a webhook body (`{"api_version": "1.0", "event": {...}}`),
     * or null when the body isn't one.
     *
     * @param  array<string, mixed>  $body
     */
    public function event(array $body): ?WebhookEvent
    {
        $event = $body['event'] ?? null;
        if (! is_array($event) || ! is_string($event['id'] ?? null) || ! is_string($event['type'] ?? null)
            || ! is_int($event['event_timestamp_ms'] ?? null)) {
            return null;
        }

        return new WebhookEvent(
            id: $event['id'],
            type: $event['type'],
            appUserIds: self::strings([$event['app_user_id'] ?? null, ...($event['aliases'] ?? []), $event['original_app_user_id'] ?? null]),
            entitlementIds: self::strings($event['entitlement_ids'] ?? []),
            productId: is_string($event['product_id'] ?? null) ? $event['product_id'] : null,
            expiresAt: self::time($event['expiration_at_ms'] ?? null),
            gracePeriodExpiresAt: self::time($event['grace_period_expiration_at_ms'] ?? null),
            priceInUsd: is_int($event['price'] ?? null) || is_float($event['price'] ?? null) ? (float) $event['price'] : null,
            paywallSeries: self::attribute($event, 'paywall_series'),
            environment: is_string($event['environment'] ?? null) ? Environment::tryFrom($event['environment']) : null,
            transferredFrom: self::strings($event['transferred_from'] ?? []),
            transferredTo: self::strings($event['transferred_to'] ?? []),
            occurredAt: self::time($event['event_timestamp_ms']),
            payload: $event,
        );
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private static function attribute(array $event, string $name): ?string
    {
        $value = $event['subscriber_attributes'][$name]['value'] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * The distinct non-empty strings in `$values`, in order.
     *
     * @return list<string>
     */
    private static function strings(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        return array_values(array_unique(array_filter($values, fn ($value) => is_string($value) && $value !== '')));
    }

    private static function time(mixed $milliseconds): ?CarbonImmutable
    {
        return is_int($milliseconds) ? CarbonImmutable::createFromTimestampMsUTC($milliseconds) : null;
    }
}
