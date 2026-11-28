<?php

declare(strict_types=1);

namespace App\Domain\Watching;

use App\Domain\Access\EpisodeAccess;
use App\Domain\Catalogue\CutKind;
use App\Integrations\Bunny\BunnyStream;
use App\Models\Viewer;

/**
 * The frame a Locked episode shows, blurred, behind its paywall (story 17):
 * the thumbnail of the Cut the Viewer would watch. Its token is for that one
 * file, so it opens nothing else of the video. A granted Episode plays instead,
 * and an unavailable one shows nothing, so neither has a frame.
 */
final readonly class EpisodeFrame
{
    public function __construct(private BunnyStream $bunny) {}

    /** The signed frame URL, valid as long as a playlist URL; null unless the Episode is Locked. */
    public function urlFor(EpisodeAccess $access, ?Viewer $viewer): ?string
    {
        $cut = $access->cutToShow($viewer?->preferred_cut ?? CutKind::Anime);

        return $cut === null ? null : $this->bunny->thumbnailUrl($cut->bunny_video_id, SignedUrlExpiry::fromNow());
    }
}
