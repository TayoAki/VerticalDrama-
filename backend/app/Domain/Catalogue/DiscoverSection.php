<?php

declare(strict_types=1);

namespace App\Domain\Catalogue;

use App\Models\Series;
use Illuminate\Database\Eloquent\Collection;

final readonly class DiscoverSection
{
    /**
     * @param  Collection<int, Series>  $series
     */
    public function __construct(
        public Trope $trope,
        public Collection $series,
    ) {}
}
