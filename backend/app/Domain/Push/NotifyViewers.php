<?php

declare(strict_types=1);

namespace App\Domain\Push;

use App\Integrations\Expo\ExpoPush;
use App\Integrations\Expo\PushMessage;
use App\Jobs\CheckPushReceipts;
use App\Models\PushToken;
use Illuminate\Support\Facades\Log;

/**
 * Sends one push to every device of the given Viewers. A device Expo already
 * knows is gone is forgotten at once; the rest are checked against their
 * receipts 15 minutes later (`CheckPushReceipts`), which forgets any that
 * Apple or Google report unregistered.
 */
final readonly class NotifyViewers
{
    /** Expo's advice: receipts are ready within about 15 minutes. */
    public const int RECEIPT_DELAY_MINUTES = 15;

    public function __construct(private ExpoPush $expo) {}

    /**
     * @param  list<string>  $viewerIds
     */
    public function __invoke(PushNotification $notification, array $viewerIds): void
    {
        /** @var list<string> $tokens */
        $tokens = PushToken::query()->whereIn('viewer_id', $viewerIds)->orderBy('id')->pluck('token')->all();
        if ($tokens === []) {
            return;
        }

        $tickets = $this->expo->send(array_map(
            fn (string $token) => new PushMessage($token, $notification->title, $notification->body, $notification->data),
            $tokens,
        ));

        $unregistered = [];
        $tokensByReceipt = [];
        foreach ($tickets as $index => $ticket) {
            if ($ticket->receiptId !== null) {
                $tokensByReceipt[$ticket->receiptId] = $tokens[$index];
            } elseif ($ticket->deviceNotRegistered()) {
                $unregistered[] = $tokens[$index];
            } else {
                Log::warning('Expo refused a push.', ['error' => $ticket->error]);
            }
        }

        PushToken::query()->whereIn('token', $unregistered)->delete();

        if ($tokensByReceipt !== []) {
            CheckPushReceipts::dispatch($tokensByReceipt)->delay(now()->addMinutes(self::RECEIPT_DELAY_MINUTES));
        }
    }
}
