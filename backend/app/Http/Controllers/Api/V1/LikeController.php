<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Access\EpisodeUnavailable;
use App\Domain\Engagement\LikeEpisode;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\LikesResource;
use App\Models\Episode;
use App\Models\Viewer;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

final class LikeController extends Controller
{
    public function update(Episode $episode, #[CurrentUser('sanctum')] Viewer $viewer, LikeEpisode $likeEpisode): JsonResponse
    {
        return $this->like($likeEpisode, $viewer, $episode, true);
    }

    public function destroy(Episode $episode, #[CurrentUser('sanctum')] Viewer $viewer, LikeEpisode $likeEpisode): JsonResponse
    {
        return $this->like($likeEpisode, $viewer, $episode, false);
    }

    private function like(LikeEpisode $likeEpisode, Viewer $viewer, Episode $episode, bool $liked): JsonResponse
    {
        try {
            $likes = $likeEpisode($viewer, $episode, $liked);
        } catch (EpisodeUnavailable) {
            abort(404);
        }

        return response()->json(LikesResource::make($likes));
    }
}
