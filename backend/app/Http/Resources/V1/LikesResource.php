<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Domain\Engagement\EpisodeLikes;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * PUT|DELETE /episodes/{id}/like: `{liked, like_count}`.
 *
 * @mixin EpisodeLikes
 */
final class LikesResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'liked' => $this->liked,
            'like_count' => $this->count,
        ];
    }
}
