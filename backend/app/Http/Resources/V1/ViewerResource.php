<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Models\Viewer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The contract's `Viewer` shape.
 *
 * @mixin Viewer
 */
final class ViewerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'preferred_cut' => $this->preferred_cut,
            'has_plus' => $this->hasPlus(),
            'plus_expires_at' => $this->plus_expires_at,
            'plus_will_renew' => $this->plus_will_renew,
            'signed_in' => $this->isSignedIn(),
        ];
    }
}
