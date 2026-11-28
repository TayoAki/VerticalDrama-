<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Domain\Access\EpisodeAccess;
use App\Models\Episode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The contract's `EpisodeSummary` shape, with `access` ruled by `EpisodeAccess`
 * for the Viewer making the request. Load the Episode's `series` and `cuts`.
 *
 * @mixin Episode
 */
final class EpisodeSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'title' => $this->title,
            'access' => EpisodeAccess::for($request->user('sanctum'), $this->resource)->ruling,
            // Watch progress (ticket 03) fills these in.
            'progress_seconds' => 0,
            'completed' => false,
        ];
    }
}
