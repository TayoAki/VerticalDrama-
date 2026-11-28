<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Access\EpisodeUnavailable;
use App\Domain\Votes\ShowVote;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\VoteResource;
use App\Models\Episode;
use App\Models\Viewer;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

final class EpisodeVoteController extends Controller
{
    public function show(Episode $episode, #[CurrentUser('sanctum')] Viewer $viewer, ShowVote $showVote): JsonResponse
    {
        try {
            $results = $showVote($viewer, $episode);
        } catch (EpisodeUnavailable) {
            abort(404);
        }

        return response()->json([
            'vote' => $results === null ? null : VoteResource::make($results),
        ]);
    }
}
