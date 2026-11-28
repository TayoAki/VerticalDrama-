<?php

declare(strict_types=1);

namespace App\Domain\Watching;

use App\Domain\Access\AccessRuling;
use App\Domain\Access\EpisodeAccess;
use App\Domain\Access\EpisodeUnavailable;
use App\Domain\Catalogue\CutKind;
use App\Integrations\Bunny\BunnyStream;
use App\Models\Series;

/**
 * Opens the web landing page for an Episode link, as an anonymous visitor:
 * `EpisodeAccess` decides, so only a Free episode gets a signed playlist. A
 * Locked episode gets nothing from Bunny, not even a thumbnail, because a
 * thumbnail's token covers the video's whole directory, playlist included.
 */
final readonly class OpenLandingPage
{
    /** The Cut a new Viewer starts with (`viewers.preferred_cut`'s default). */
    private const CutKind DEFAULT_CUT = CutKind::Anime;

    public function __construct(private BunnyStream $bunny) {}

    /**
     * @throws EpisodeUnavailable for an unknown Episode, one before its Drop,
     *                            or one nobody can watch now
     */
    public function __invoke(Series $series, int $number): LandingPage
    {
        $episode = $series->droppedEpisodes()->where('number', $number)->with('cuts')->first()
            ?? throw new EpisodeUnavailable;
        $access = EpisodeAccess::for(null, $episode);

        return match ($access->ruling) {
            AccessRuling::Unavailable => throw new EpisodeUnavailable,
            AccessRuling::Locked => new LandingPage($episode, playlistUrl: null),
            AccessRuling::Granted => new LandingPage($episode, playlistUrl: $this->bunny->signedPlaylistUrl(
                $access->cutToPlay(self::DEFAULT_CUT)->bunny_video_id,
                now()->toImmutable()->startOfSecond()->addHours(StartPlayback::URL_LIFETIME_HOURS),
            )),
        };
    }
}
