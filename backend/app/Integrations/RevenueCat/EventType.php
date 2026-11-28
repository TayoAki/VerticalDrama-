<?php

declare(strict_types=1);

namespace App\Integrations\RevenueCat;

/**
 * The RevenueCat webhook event types Headcanon acts on
 * (https://www.revenuecat.com/docs/integrations/webhooks/event-types-and-fields).
 * RevenueCat sends others too, and adds new ones; those are logged as they
 * come and change nothing.
 */
enum EventType: string
{
    /** The dashboard's "Send test event": nothing happened to anyone. */
    case Test = 'TEST';
    case InitialPurchase = 'INITIAL_PURCHASE';
    case Renewal = 'RENEWAL';
    case Uncancellation = 'UNCANCELLATION';
    case ProductChange = 'PRODUCT_CHANGE';
    case SubscriptionExtended = 'SUBSCRIPTION_EXTENDED';
    /** Auto-renew turned off, or a refund. */
    case Cancellation = 'CANCELLATION';
    case Expiration = 'EXPIRATION';
    case BillingIssue = 'BILLING_ISSUE';
    /** A restore moved the purchase from one App User ID to another. */
    case Transfer = 'TRANSFER';
}
