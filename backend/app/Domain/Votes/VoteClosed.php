<?php

declare(strict_types=1);

namespace App\Domain\Votes;

use RuntimeException;

/**
 * The Vote has closed, so it takes no more Ballots.
 */
final class VoteClosed extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('This Vote has closed.');
    }
}
