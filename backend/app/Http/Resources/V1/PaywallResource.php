<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Domain\Access\Paywall;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The contract's `Paywall` shape.
 *
 * @mixin Paywall
 */
final class PaywallResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'series_id' => $this->series->id,
            'series_title' => $this->series->title,
            'episode_number' => $this->episodeNumber,
            'remaining_episode_count' => $this->remainingEpisodeCount,
        ];
    }
}
