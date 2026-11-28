<?php

declare(strict_types=1);

namespace App\Domain\Catalogue;

use App\Models\Series;
use App\Models\Viewer;
use Illuminate\Database\Eloquent\Collection;

/**
 * The Discover catalogue: one section per Trope that has a Series, in the
 * Trope's fixed order, with Live Series before Coming soon ones.
 */
final class Discover
{
    /**
     * Each Series comes with whether the Viewer has a Reminder on it (`reminded`).
     *
     * @return list<DiscoverSection>
     */
    public function sections(Viewer $viewer): array
    {
        /** @var Collection<int, Series> $series */
        $series = Series::query()
            ->withCount('droppedEpisodes')
            ->withExists(Series::remindedBy($viewer))
            ->orderByRaw('case when status = ? then 0 else 1 end', [SeriesStatus::Live->value])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $sections = [];
        foreach (Trope::cases() as $trope) {
            $inTrope = $series->filter(fn (Series $one) => $one->trope === $trope)->values();
            if ($inTrope->isNotEmpty()) {
                $sections[] = new DiscoverSection($trope, $inTrope);
            }
        }

        return $sections;
    }
}
