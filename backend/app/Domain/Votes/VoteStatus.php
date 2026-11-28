<?php

declare(strict_types=1);

namespace App\Domain\Votes;

/**
 * Whether Viewers can still cast Ballots in a Vote. The values are the API's
 * `Vote.status` strings.
 */
enum VoteStatus: string
{
    case Open = 'open';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Closed => 'Closed',
        };
    }
}
