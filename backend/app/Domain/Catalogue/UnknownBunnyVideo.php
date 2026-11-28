<?php

declare(strict_types=1);

namespace App\Domain\Catalogue;

use DomainException;

final class UnknownBunnyVideo extends DomainException
{
    public function __construct(public readonly string $guid)
    {
        parent::__construct("Bunny has no video {$guid}");
    }
}
