<?php

declare(strict_types=1);

namespace App\Domain\Engagement;

use App\Domain\Access\AccessRuling;
use App\Domain\Access\EpisodeAccess;
use App\Domain\Access\EpisodeUnavailable;
use App\Models\Episode;
use App\Models\Like;
use App\Models\Viewer;

/**
 * A Viewer likes an Episode, or takes the like back. Each Viewer counts once,
 * so both are idempotent.
 *
 * A Viewer may like any Episode they can see, Locked ones included: the feed
 * shows Locked episodes with their rail and like count, and the spec asks for
 * granted Episode access only for Ballots. An unavailable Episode can't be
 * liked or unliked.
 */
final class LikeEpisode
{
    /**
     * @throws EpisodeUnavailable when the Viewer can't see the Episode
     */
    public function __invoke(Viewer $viewer, Episode $episode, bool $liked): EpisodeLikes
    {
        $episode->loadMissing(['series', 'cuts']);
        if (EpisodeAccess::for($viewer, $episode)->ruling === AccessRuling::Unavailable) {
            throw new EpisodeUnavailable;
        }

        if ($liked) {
            // Insert-or-ignore, so two likes sent at once can't collide on the unique pair.
            Like::query()->insertOrIgnore([
                'viewer_id' => $viewer->id,
                'episode_id' => $episode->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            Like::query()->whereBelongsTo($viewer)->whereBelongsTo($episode)->delete();
        }

        return new EpisodeLikes($liked, $episode->likes()->count());
    }
}
