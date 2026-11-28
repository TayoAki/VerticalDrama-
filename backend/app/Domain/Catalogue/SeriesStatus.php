<?php

declare(strict_types=1);

namespace App\Domain\Catalogue;

enum SeriesStatus: string
{
    case Live = 'live';
    case ComingSoon = 'coming_soon';

    public function label(): string
    {
        return match ($this) {
            self::Live => 'Live',
            self::ComingSoon => 'Coming soon',
        };
    }
}
