<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Domain\Watching\Playback;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The 200 answer of POST /episodes/{id}/playback.
 *
 * @mixin Playback
 */
final class PlaybackResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'url' => $this->url,
            'expires_at' => $this->expiresAt,
            'cut' => $this->cut,
            'available_cuts' => $this->availableCuts,
            'cliffhanger_at_seconds' => $this->cliffhangerAtSeconds,
            'resume_at_seconds' => $this->resumeAtSeconds,
        ];
    }
}
