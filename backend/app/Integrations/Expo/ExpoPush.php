<?php

declare(strict_types=1);

namespace App\Integrations\Expo;

/**
 * Expo's push notification service, which delivers to iOS (APNs) and Android
 * (FCM) for us. Bound to `HttpExpoPush`; tests use `FakeExpoPush`.
 *
 * Sending answers a ticket per message right away. Whether the phone got it is
 * only known later, from the receipt for that ticket (ready within about 15
 * minutes, kept for 24 hours).
 */
interface ExpoPush
{
    /**
     * @param  list<PushMessage>  $messages  any number: the adapter batches them
     * @return list<PushTicket> one per message, in the same order
     */
    public function send(array $messages): array;

    /**
     * @param  list<string>  $receiptIds  from the tickets `send` returned
     * @return array<string, PushReceipt> by receipt id; a receipt that isn't ready is left out
     */
    public function receipts(array $receiptIds): array;
}
