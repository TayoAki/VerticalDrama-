<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Models\Series;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The contract's `SeriesCard` shape. Load the Series with
 * `withCount('droppedEpisodes')`: Episodes before their Drop don't count.
 *
 * @mixin Series
 */
class SeriesCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'world' => $this->world,
            'trope' => $this->trope,
            'trope_label' => $this->trope->label(),
            'status' => $this->status,
            'drops_at' => $this->drops_at,
            'poster_url' => $this->posterUrl(),
            'episode_count' => $this->dropped_episodes_count,
            'free_episode_count' => $this->free_episode_count,
            // My List (ticket 07) and Reminders (ticket 09) fill these in.
            'saved' => false,
            'reminded' => false,
        ];
    }
}
