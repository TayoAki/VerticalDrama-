<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\EpisodeSummaryResource;
use App\Http\Resources\V1\SeriesDetailResource;
use App\Models\Series;
use App\Models\Viewer;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

final class SeriesController extends Controller
{
    public function show(Series $series, #[CurrentUser('sanctum')] Viewer $viewer): JsonResponse
    {
        $series->load([
            'partner',
            'droppedEpisodes.cuts',
            'droppedEpisodes.watchProgress' => fn ($query) => $query->whereBelongsTo($viewer),
        ])->loadCount('droppedEpisodes')->loadExists(Series::cardStateOf($viewer));

        return response()->json([
            'series' => SeriesDetailResource::make($series),
            'episodes' => EpisodeSummaryResource::collection($series->droppedEpisodes),
        ]);
    }
}
