<?php

declare(strict_types=1);

namespace App\Integrations\Expo;

/**
 * Whether Apple or Google accepted a message Expo passed on: ok, or an error
 * code (such as `DeviceNotRegistered` or `InvalidCredentials`).
 */
final readonly class PushReceipt
{
    public function __construct(public ?string $error = null) {}

    /** The app was uninstalled, or the Viewer turned notifications off: stop sending to the token. */
    public function deviceNotRegistered(): bool
    {
        return $this->error === 'DeviceNotRegistered';
    }
}
