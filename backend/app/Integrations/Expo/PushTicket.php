<?php

declare(strict_types=1);

namespace App\Integrations\Expo;

/**
 * Expo's answer to one message: accepted, with the id of its future receipt,
 * or refused with an error code (such as `DeviceNotRegistered`).
 */
final readonly class PushTicket
{
    public function __construct(
        public ?string $receiptId,
        public ?string $error = null,
    ) {}

    /** The app was uninstalled, or the Viewer turned notifications off: stop sending to the token. */
    public function deviceNotRegistered(): bool
    {
        return $this->error === 'DeviceNotRegistered';
    }
}
