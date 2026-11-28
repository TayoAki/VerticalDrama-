<?php

declare(strict_types=1);

namespace App\Integrations\Apple;

use RuntimeException;

/**
 * The identity token isn't one Apple issued for this app, or it has expired.
 */
final class InvalidIdentityToken extends RuntimeException {}
