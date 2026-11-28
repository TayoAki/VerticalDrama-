<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A report as the Viewer who made it sees it.
 *
 * @mixin Report
 */
final class ReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'episode_id' => $this->episode_id,
            'reason' => $this->reason,
            'details' => $this->details,
            'status' => $this->status,
        ];
    }
}
