<?php

declare(strict_types=1);

namespace App\Domain\Votes;

use RuntimeException;

/**
 * The Viewer already cast their Ballot in this Vote, and a Ballot can't change.
 */
final class AlreadyVoted extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('You already voted.');
    }
}
