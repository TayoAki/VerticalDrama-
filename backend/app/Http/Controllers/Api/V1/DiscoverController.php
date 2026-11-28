<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Catalogue\Discover;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\DiscoverSectionResource;
use App\Models\Viewer;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

final class DiscoverController extends Controller
{
    public function index(#[CurrentUser('sanctum')] Viewer $viewer, Discover $discover): JsonResponse
    {
        return response()->json([
            'sections' => DiscoverSectionResource::collection($discover->sections($viewer)),
        ]);
    }
}
