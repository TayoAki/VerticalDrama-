<?php

declare(strict_types=1);

namespace App\Integrations\RevenueCat;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * RevenueCat's REST API v1, with a v1 secret API key. One call, Get or Create
 * Customer (`GET /v1/subscribers/{app_user_id}`), returns the `plus`
 * entitlement by its identifier, with its expiry and the subscription behind
 * it. API v2 would need the project id, the entitlement's internal id and a
 * second call for the renewal status.
 * https://www.revenuecat.com/docs/api-v1/customers
 */
final readonly class HttpRevenueCat implements RevenueCat
{
    private const string API = 'https://api.revenuecat.com/v1';

    private const int TIMEOUT_SECONDS = 10;

    public function __construct(
        private string $secretApiKey,
        private string $plusEntitlementId,
    ) {}

    public function plusFor(string $appUserId): PlusEntitlement
    {
        try {
            // No X-Platform header: that would mark the customer as seen in the app.
            $customer = Http::baseUrl(self::API)
                ->withToken($this->secretApiKey)
                ->acceptJson()
                ->timeout(self::TIMEOUT_SECONDS)
                ->get('subscribers/'.rawurlencode($appUserId))
                ->throw()
                ->json();
        } catch (ConnectionException|RequestException $exception) {
            throw new RevenueCatUnavailable($exception->getMessage(), previous: $exception);
        }

        $asOf = CarbonImmutable::createFromTimestampMsUTC($customer['request_date_ms']);
        $entitlement = $customer['subscriber']['entitlements'][$this->plusEntitlementId] ?? null;
        if ($entitlement === null) {
            return PlusEntitlement::none($asOf);
        }

        // Keyed by store product id; a Google Play base plan is a separate `product_plan_identifier`.
        $productId = $entitlement['product_identifier'];
        $subscription = $customer['subscriber']['subscriptions'][$productId] ?? null;

        return new PlusEntitlement(
            // Access lasts through a billing grace period, which ends after the paid period.
            expiresAt: self::latest($entitlement['expires_date'] ?? null, $entitlement['grace_period_expires_date'] ?? null),
            productId: $productId,
            // As the SDK reckons it: no renewal once the customer unsubscribed, a charge failed or it was refunded.
            willRenew: $subscription !== null
                && ($subscription['unsubscribe_detected_at'] ?? null) === null
                && ($subscription['billing_issues_detected_at'] ?? null) === null
                && ($subscription['refunded_at'] ?? null) === null,
            asOf: $asOf,
        );
    }

    private static function latest(?string ...$times): ?CarbonImmutable
    {
        $parsed = array_map(CarbonImmutable::parse(...), array_filter($times));

        return $parsed === [] ? null : max($parsed);
    }
}
