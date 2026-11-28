<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * PUT|DELETE /series/{id}/reminder: `{reminded}`, whether the Viewer now has
 * a Reminder on the Series. Make it from that bool.
 */
final class RemindedResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return ['reminded' => (bool) $this->resource];
    }
}
