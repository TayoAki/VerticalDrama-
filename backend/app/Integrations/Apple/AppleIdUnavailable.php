<?php

declare(strict_types=1);

namespace App\Integrations\Apple;

use RuntimeException;

/**
 * Apple couldn't be reached, or refused a request: its keys couldn't be
 * fetched (so no identity token can be checked now), or its REST API turned
 * down a token exchange or revocation.
 */
final class AppleIdUnavailable extends RuntimeException {}
