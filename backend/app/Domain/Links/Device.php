<?php

declare(strict_types=1);

namespace App\Domain\Links;

/**
 * What a web visitor is browsing on, which decides how the landing page hands
 * them to the app. Read from the User-Agent, in-app browsers (Instagram,
 * Facebook, TikTok) included. iPadOS Safari reports itself as a Mac, so iPads
 * count as desktop and get the QR code.
 */
enum Device
{
    case Ios;
    case Android;
    case Desktop;

    public static function fromUserAgent(?string $userAgent): self
    {
        return match (true) {
            preg_match('/iPhone|iPad|iPod/', (string) $userAgent) === 1 => self::Ios,
            str_contains((string) $userAgent, 'Android') => self::Android,
            default => self::Desktop,
        };
    }
}
