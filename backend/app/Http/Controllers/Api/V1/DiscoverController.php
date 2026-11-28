<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Catalogue\Discover;
use App\Domain\Catalogue\DiscoverSection;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\SeriesCardResource;
use App\Models\Viewer;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

final class DiscoverController extends Controller
{
    public function index(Discover $discover, #[CurrentUser('sanctum')] Viewer $viewer): JsonResponse
    {
        return response()->json([
            'sections' => array_map(fn (DiscoverSection $section) => [
                'trope' => $section->trope,
                'label' => $section->trope->label(),
                'series' => SeriesCardResource::collection($section->series),
            ], $discover->sections($viewer)),
        ]);
    }
}
