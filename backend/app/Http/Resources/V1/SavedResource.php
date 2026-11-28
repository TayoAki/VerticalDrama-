<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * PUT|DELETE /series/{id}/save: `{saved}`, whether the Series is now in the
 * Viewer's My List. Make it from that bool.
 */
final class SavedResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return ['saved' => (bool) $this->resource];
    }
}
