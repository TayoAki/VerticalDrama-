<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Domain\Push\PruneDevices;
use App\Integrations\Expo\ExpoPush;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Reads the receipts of pushes `NotifyViewers` sent, and forgets every device
 * Apple or Google reported unregistered (`PruneDevices`).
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
        $answers = [];
        foreach ($expo->receipts(array_keys($this->tokensByReceipt)) as $receiptId => $receipt) {
            $answers[$this->tokensByReceipt[$receiptId]] = $receipt;
        }

        PruneDevices::after($answers, 'A push was not delivered.');
    }

    /** Receipts stay on Expo for 24 hours, so a delayed retry can still read them. */
    public function backoff(): int
    {
        return 300;
    }
}
