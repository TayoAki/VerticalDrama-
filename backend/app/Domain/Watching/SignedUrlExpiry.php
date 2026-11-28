<?php

declare(strict_types=1);

namespace App\Domain\Watching;

use Carbon\CarbonImmutable;

/**
 * When a signed Bunny URL handed out now stops working: 6 hours from now
 * (spec), to the whole second, so the `expires_at` the API answers is exactly
 * the expiry the URL is signed with.
 */
final class SignedUrlExpiry
{
    public const int LIFETIME_HOURS = 6;

    public static function fromNow(): CarbonImmutable
    {
        return now()->toImmutable()->startOfSecond()->addHours(self::LIFETIME_HOURS);
    }
}
