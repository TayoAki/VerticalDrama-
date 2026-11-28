<?php

declare(strict_types=1);

namespace App\Integrations\Expo;

/**
 * An in-memory Expo push service for tests. It accepts every message except
 * those to devices `uninstall()` names, and records what it accepted.
 */
final class FakeExpoPush implements ExpoPush
{
    /** @var list<PushMessage> */
    private array $sent = [];

    /** @var array<string, string> the token each receipt id was issued for */
    private array $tokensByReceipt = [];

    /** @var array<string, true> tokens Expo refuses at once */
    private array $uninstalled = [];

    /** @var array<string, true> tokens Expo accepts but whose receipts say DeviceNotRegistered */
    private array $uninstalledBeforeDelivery = [];

    /** @var list<list<string>> the receipt ids asked about, per call */
    private array $receiptRequests = [];

    public function send(array $messages): array
    {
        $tickets = [];
        foreach ($messages as $message) {
            if (isset($this->uninstalled[$message->to])) {
                $tickets[] = new PushTicket(null, 'DeviceNotRegistered');

                continue;
            }
            $receiptId = 'receipt-'.(count($this->tokensByReceipt) + 1);
            $this->tokensByReceipt[$receiptId] = $message->to;
            $this->sent[] = $message;
            $tickets[] = new PushTicket($receiptId);
        }

        return $tickets;
    }

    public function receipts(array $receiptIds): array
    {
        $this->receiptRequests[] = $receiptIds;

        $receipts = [];
        foreach ($receiptIds as $receiptId) {
            $token = $this->tokensByReceipt[$receiptId] ?? null;
            if ($token !== null) {
                $receipts[$receiptId] = new PushReceipt(isset($this->uninstalledBeforeDelivery[$token]) ? 'DeviceNotRegistered' : null);
            }
        }

        return $receipts;
    }

    /** The app on this device is gone: Expo refuses messages to it with DeviceNotRegistered. */
    public function uninstall(string $token): void
    {
        $this->uninstalled[$token] = true;
    }

    /** Expo accepts messages to this device, but Apple or Google then report it unregistered. */
    public function uninstallBeforeDelivery(string $token): void
    {
        $this->uninstalledBeforeDelivery[$token] = true;
    }

    /**
     * Every message Expo accepted, in order.
     *
     * @return list<PushMessage>
     */
    public function sent(): array
    {
        return $this->sent;
    }

    /**
     * @return list<PushMessage>
     */
    public function sentTo(string $token): array
    {
        return array_values(array_filter($this->sent, fn (PushMessage $message) => $message->to === $token));
    }

    /**
     * @return list<list<string>>
     */
    public function receiptRequests(): array
    {
        return $this->receiptRequests;
    }
}
