<?php

declare(strict_types=1);

namespace App\Domain\Links;

use RuntimeException;

/**
 * An Episode link was opened on the app link host (`APP_LINK_CTA_HOST`).
 * iOS opens those links in the app when it's installed, so reaching the web
 * means it isn't: the visitor goes on to `$url`, the store for their device.
 */
final class AppNotInstalled extends RuntimeException
{
    public function __construct(public readonly string $url)
    {
        parent::__construct('The app isn’t installed.');
    }
}
