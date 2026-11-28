<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Domain\Catalogue\DiscoverSection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One section of GET /discover: `{trope, label, series: SeriesCard[]}`.
 *
 * @mixin DiscoverSection
 */
final class DiscoverSectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'trope' => $this->trope,
            'label' => $this->trope->label(),
            'series' => SeriesCardResource::collection($this->series),
        ];
    }
}
