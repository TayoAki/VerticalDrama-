<?php

declare(strict_types=1);

namespace App\Domain\Catalogue;

/**
 * The two renders of an Episode. A Viewer's preferred Cut uses the same values.
 */
enum CutKind: string
{
    case Anime = 'anime';
    case Real = 'real';
}
