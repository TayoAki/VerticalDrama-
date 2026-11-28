<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Integrations\Expo\ExpoPush;
use App\Models\PushToken;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Reads the receipts of pushes `NotifyViewers` sent, and forgets every device
 * Apple or Google reported unregistered (the app was uninstalled, or the
 * Viewer turned notifications off), so it gets no more pushes. The app
 * registers its token again on its next launch with permission.
 */
final class CheckPushReceipts implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @param  array<string, string>  $tokensByReceipt  the token each receipt id is for
     */
    public function __construct(public array $tokensByReceipt) {}

    public function handle(ExpoPush $expo): void
    {
        $unregistered = [];
        foreach ($expo->receipts(array_keys($this->tokensByReceipt)) as $receiptId => $receipt) {
            if ($receipt->deviceNotRegistered()) {
                $unregistered[] = $this->tokensByReceipt[$receiptId];
            } elseif ($receipt->error !== null) {
                Log::warning('A push was not delivered.', ['error' => $receipt->error]);
            }
        }

        PushToken::query()->whereIn('token', $unregistered)->delete();
    }

    /** Receipts stay on Expo for 24 hours, so a delayed retry can still read them. */
    public function backoff(): int
    {
        return 300;
    }
}
