<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Domain\Access\EpisodeAccess;
use App\Domain\Watching\EpisodeFrame;
use App\Models\Episode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The contract's `EpisodeSummary` shape, with `access` ruled by `EpisodeAccess`
 * and the progress of the Viewer making the request. Load the Episode's
 * `series`, `cuts` and `watchProgress` (constrained to that Viewer).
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
        $viewer = $request->user('sanctum');
        $progress = $this->progressOf($viewer);
        $access = EpisodeAccess::for($viewer, $this->resource);

        return [
            'id' => $this->id,
            'number' => $this->number,
            'title' => $this->title,
            'access' => $access->ruling,
            'progress_seconds' => $progress->position_seconds ?? 0,
            'completed' => $progress?->isCompleted() ?? false,
            // Null unless Locked: the frame the paywall shows, blurred.
            'frame_url' => app(EpisodeFrame::class)->urlFor($access, $viewer),
        ];
    }
}
