<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Plus\RefreshPlus;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ViewerResource;
use App\Integrations\RevenueCat\RevenueCatUnavailable;
use App\Models\Viewer;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

/**
 * POST /api/v1/me/plus/refresh: the Viewer, after pulling their Plus from RevenueCat.
 */
final class RefreshPlusController extends Controller
{
    public function __invoke(#[CurrentUser('sanctum')] Viewer $viewer, RefreshPlus $refreshPlus): JsonResponse
    {
        try {
            $viewer = $refreshPlus($viewer);
        } catch (RevenueCatUnavailable) {
            abort(503, 'Couldn’t reach RevenueCat. Try again.');
        }

        return response()->json([
            'viewer' => ViewerResource::make($viewer),
        ]);
    }
}
