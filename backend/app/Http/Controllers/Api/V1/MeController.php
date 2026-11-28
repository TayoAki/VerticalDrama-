<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Viewers\SetPreferredCut;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateMeRequest;
use App\Http\Resources\V1\ViewerResource;
use App\Models\Viewer;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

final class MeController extends Controller
{
    public function show(#[CurrentUser('sanctum')] Viewer $viewer): JsonResponse
    {
        return response()->json([
            'viewer' => ViewerResource::make($viewer),
        ]);
    }

    public function update(UpdateMeRequest $request, #[CurrentUser('sanctum')] Viewer $viewer, SetPreferredCut $setPreferredCut): JsonResponse
    {
        return response()->json([
            'viewer' => ViewerResource::make($setPreferredCut($viewer, $request->preferredCut())),
        ]);
    }
}
