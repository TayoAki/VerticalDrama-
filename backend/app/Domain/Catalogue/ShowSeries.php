<?php

declare(strict_types=1);

namespace App\Domain\Catalogue;

use App\Models\Series;
use App\Models\Viewer;

/**
 * A Series page as a Viewer sees it: the Series as a card with its synopsis
 * and Partner, and its dropped Episodes with their Cuts (for Episode access)
 * and the Viewer's progress. Episodes before their Drop are invisible, so
 * they're left out.
 */
final class ShowSeries
{
    public function __invoke(Series $series, Viewer $viewer): Series
    {
        return Series::query()
            ->asCardsFor($viewer)
            ->with([
                'partner',
                'droppedEpisodes.cuts',
                'droppedEpisodes.watchProgress' => fn ($query) => $query->whereBelongsTo($viewer),
            ])
            ->findOrFail($series->id);
    }
}
