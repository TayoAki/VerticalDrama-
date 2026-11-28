<?php

declare(strict_types=1);

namespace App\Domain\Watching;

use App\Domain\Access\EpisodeAccess;
use App\Domain\Access\EpisodeLocked;
use App\Domain\Access\EpisodeUnavailable;
use App\Domain\Catalogue\CutKind;
use App\Integrations\Bunny\BunnyStream;
use App\Models\Episode;
use App\Models\Viewer;

/**
 * Starts playing an Episode for a Viewer: asks `EpisodeAccess`, picks the Cut
 * and signs its playlist URL.
 */
final readonly class StartPlayback
{
    /** How long a signed playlist URL works (spec: 6 hours). */
    public const int URL_LIFETIME_HOURS = 6;

    public function __construct(private BunnyStream $bunny) {}

    /**
     * @throws EpisodeLocked with the Paywall, when the Viewer needs Plus
     * @throws EpisodeUnavailable when nobody can play the Episode now
     */
    public function __invoke(Viewer $viewer, Episode $episode, ?CutKind $cut = null): Playback
    {
        $episode->loadMissing(['series', 'cuts']);
        $access = EpisodeAccess::for($viewer, $episode);
        $access->ensureGranted();

        // Granted means at least one Cut is ready.
        $playing = $access->cutToPlay($cut ?? $viewer->preferred_cut);
        // Whole seconds, so `expires_at` is exactly the expiry the URL is signed with.
        $expiresAt = now()->toImmutable()->startOfSecond()->addHours(self::URL_LIFETIME_HOURS);

        return new Playback(
            url: $this->bunny->signedPlaylistUrl($playing->bunny_video_id, $expiresAt),
            expiresAt: $expiresAt,
            cut: $playing->kind,
            availableCuts: $access->availableCuts(),
            cliffhangerAtSeconds: $episode->cliffhanger_at_seconds,
            resumeAtSeconds: $episode->watchProgress()->whereBelongsTo($viewer)->first()?->resumeAtSeconds() ?? 0,
        );
    }
}
