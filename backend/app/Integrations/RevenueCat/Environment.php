<?php

declare(strict_types=1);

namespace App\Integrations\RevenueCat;

/**
 * Where a RevenueCat event's purchase happened: the real stores, or Apple's
 * and Google's sandbox (TestFlight, App Review), which earns nothing.
 */
enum Environment: string
{
    case Production = 'PRODUCTION';
    case Sandbox = 'SANDBOX';
}
