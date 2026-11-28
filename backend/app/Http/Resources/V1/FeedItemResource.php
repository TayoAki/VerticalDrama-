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
            // Likes (ticket 07) fill these in.
            'like_count' => 0,
            'liked' => false,
            'share_url' => app(AppLinks::class)->episodeLink($this->resource),
            // The Series poster, not a frame of the Episode: a Bunny thumbnail's
            // token covers the whole video directory, playlist included, so one
            // must never be signed for an Episode the Viewer can't play.
            'poster_url' => $series->posterUrl(),
            // Open or closed: the app shows a closed Vote's winner at the Cliffhanger too.
            'has_vote' => (bool) $this->vote_exists,
        ];
    }
}
