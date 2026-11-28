<?php

declare(strict_types=1);

namespace App\Domain\Viewers;

use RuntimeException;

/**
 * The Viewer is already linked to a different Apple identity. They sign out
 * first, which makes the phone a new anonymous Viewer.
 */
final class SignedInAsSomeoneElse extends RuntimeException {}
