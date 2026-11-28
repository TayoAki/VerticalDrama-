<?php

declare(strict_types=1);

namespace App\Integrations\RevenueCat;

use RuntimeException;

/**
 * RevenueCat's REST API didn't answer, or refused the request.
 */
final class RevenueCatUnavailable extends RuntimeException {}
