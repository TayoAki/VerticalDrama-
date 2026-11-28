<?php

declare(strict_types=1);

namespace App\Domain\Access;

use RuntimeException;

/**
 * Thrown when something only a Viewer with Episode access may do (play, save
 * progress, cast a Ballot) is asked about an Episode that isn't granted.
 */
abstract class NoEpisodeAccess extends RuntimeException {}
