<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\EpisodeSummaryResource;
use App\Http\Resources\V1\SeriesDetailResource;
use App\Models\Series;
use Illuminate\Http\JsonResponse;

final class SeriesController extends Controller
{
    public function show(Series $series): JsonResponse
    {
        $series->load(['partner', 'episodes.cuts'])->loadCount('episodes');

        return response()->json([
            'series' => SeriesDetailResource::make($series),
            'episodes' => EpisodeSummaryResource::collection($series->episodes),
        ]);
    }
}
