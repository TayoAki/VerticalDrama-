<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Models\Series;
use Illuminate\Http\Request;

/**
 * The contract's `SeriesDetail` shape: a `SeriesCard` plus synopsis and Partner.
 *
 * @mixin Series
 */
final class SeriesDetailResource extends SeriesCardResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'synopsis' => $this->synopsis,
            'partner_name' => $this->partner?->name,
        ];
    }
}
