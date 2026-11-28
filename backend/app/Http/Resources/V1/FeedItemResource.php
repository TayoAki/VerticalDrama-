<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Domain\Links\AppLinks;
use App\Models\Episode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The contract's `FeedItem` shape, for one Episode as `Feed` loads it.
 *
 * @mixin Episode
 */
final class FeedItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $series = $this->series;

        return [
            'episode' => EpisodeSummaryResource::make($this->resource),
            'series' => SeriesCardResource::make($series),
            'episode_count' => $series->dropped_episodes_count,
            'like_count' => $this->likes_count,
            'liked' => (bool) $this->liked,
            'share_url' => app(AppLinks::class)->episodeLink($this->resource),
            // The Series poster. A Locked episode's own frame is `episode.frame_url`.
            'poster_url' => $series->posterUrl(),
            // Open or closed: the app shows a closed Vote's winner at the Cliffhanger too.
            'has_vote' => (bool) $this->vote_exists,
            // This Episode resolves a Vote the Viewer's pick won: "You voted for this".
            'voted_for_this' => (bool) $this->voted_for_this,
        ];
    }
}
