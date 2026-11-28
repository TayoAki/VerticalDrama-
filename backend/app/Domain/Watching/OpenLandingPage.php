<?php

declare(strict_types=1);

namespace App\Domain\Watching;

use App\Domain\Access\AccessRuling;
use App\Domain\Access\EpisodeAccess;
use App\Domain\Access\EpisodeUnavailable;
use App\Domain\Catalogue\CutKind;
use App\Domain\Links\AppLinks;
use App\Domain\Links\AppNotInstalled;
use App\Domain\Links\Device;
use App\Integrations\Bunny\BunnyStream;
use App\Models\Series;
use Illuminate\Container\Attributes\Config;

/**
 * Opens the web landing page for an Episode link, as an anonymous visitor:
 * `EpisodeAccess` decides, so only a Free episode gets a signed playlist. A
 * Locked episode gets nothing from Bunny, not even a thumbnail, because a
 * thumbnail's token covers the video's whole directory, playlist included.
 * The visitor's device decides how the page hands them to the app. On the
 * app link host there is no page: the visitor goes to the store.
 */
final readonly class OpenLandingPage
{
    /** The Cut a new Viewer starts with (`viewers.preferred_cut`'s default). */
    private const CutKind DEFAULT_CUT = CutKind::Anime;

    public function __construct(
        private BunnyStream $bunny,
        private AppLinks $links,
        #[Config('services.meta.pixel_id')] private ?string $pixelId,
    ) {}

    /**
     * @param  string  $host  the host the link was opened on
     *
     * @throws AppNotInstalled on the app link host, with the store to go to
     * @throws EpisodeUnavailable for an unknown Episode, one before its Drop,
     *                            or one nobody can watch now
     */
    public function __invoke(Series $series, int $number, ?string $userAgent, string $host): LandingPage
    {
        $device = Device::fromUserAgent($userAgent);
        if ($this->links->isCtaHost($host)) {
            throw new AppNotInstalled($this->links->notInstalledUrl($series, $number, $device));
        }

        $episode = $series->droppedEpisodes()->where('number', $number)->with('cuts')->first()
            ?? throw new EpisodeUnavailable;
        $access = EpisodeAccess::for(null, $episode);

        $playlistUrl = match ($access->ruling) {
            AccessRuling::Unavailable => throw new EpisodeUnavailable,
            AccessRuling::Locked => null,
            AccessRuling::Granted => $this->bunny->signedPlaylistUrl(
                $access->cutToPlay(self::DEFAULT_CUT)->bunny_video_id,
                SignedUrlExpiry::fromNow(),
            ),
        };

        return new LandingPage(
            episode: $episode,
            playlistUrl: $playlistUrl,
            device: $device,
            link: $this->links->episodeLink($episode),
            continueUrl: $this->links->continueUrl($episode, $device),
            appStoreId: $this->links->appStoreId(),
            pixelId: $this->pixelId === '' ? null : $this->pixelId,
        );
    }
}
