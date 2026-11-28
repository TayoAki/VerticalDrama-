<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Access\EpisodeUnavailable;
use App\Domain\Trust\ReportEpisode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ReportEpisodeRequest;
use App\Http\Resources\V1\ReportResource;
use App\Models\Episode;
use App\Models\Viewer;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

/**
 * POST /api/v1/episodes/{id}/reports: puts a Viewer's report in Staff's queue.
 */
final class ReportController extends Controller
{
    public function store(ReportEpisodeRequest $request, Episode $episode, #[CurrentUser('sanctum')] Viewer $viewer, ReportEpisode $reportEpisode): JsonResponse
    {
        try {
            $report = $reportEpisode($viewer, $episode, $request->reason(), $request->details());
        } catch (EpisodeUnavailable) {
            abort(404);
        }

        return response()->json(['report' => ReportResource::make($report)], 201);
    }
}
