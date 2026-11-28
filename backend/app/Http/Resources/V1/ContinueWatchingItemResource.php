<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Domain\Watching\ContinueWatchingItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One item of GET /continue-watching: `{series, episode, position_seconds}`.
 *
 * @mixin ContinueWatchingItem
 */
final class ContinueWatchingItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'series' => SeriesCardResource::make($this->series),
            'episode' => EpisodeSummaryResource::make($this->resume->episode),
            'position_seconds' => $this->resume->positionSeconds,
        ];
    }
}
