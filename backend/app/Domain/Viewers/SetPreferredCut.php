<?php

declare(strict_types=1);

namespace App\Domain\Viewers;

use App\Domain\Catalogue\CutKind;
use App\Models\Viewer;

/**
 * Remembers which Cut a Viewer wants, across Episodes, Series and launches.
 */
final class SetPreferredCut
{
    public function __invoke(Viewer $viewer, CutKind $cut): Viewer
    {
        $viewer->update(['preferred_cut' => $cut]);

        return $viewer;
    }
}
