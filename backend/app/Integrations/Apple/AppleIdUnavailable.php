<?php

declare(strict_types=1);

namespace App\Integrations\Apple;

use RuntimeException;

/**
 * Apple's keys couldn't be fetched, so no identity token can be checked now.
 */
final class AppleIdUnavailable extends RuntimeException {}
