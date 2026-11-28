<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Access\EpisodeLocked;
use App\Domain\Access\EpisodeUnavailable;
use App\Domain\Watching\StartPlayback;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StartPlaybackRequest;
use App\Http\Resources\V1\PaywallResource;
use App\Http\Resources\V1\PlaybackResource;
use App\Models\Episode;
use App\Models\Viewer;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

final class PlaybackController extends Controller
{
    public function store(StartPlaybackRequest $request, Episode $episode, #[CurrentUser('sanctum')] Viewer $viewer, StartPlayback $startPlayback): JsonResponse
    {
        try {
            $playback = $startPlayback($viewer, $episode, $request->cut());
        } catch (EpisodeLocked $locked) {
            return response()->json(['paywall' => PaywallResource::make($locked->paywall)], 402);
        } catch (EpisodeUnavailable) {
            abort(404);
        }

        return response()->json(PlaybackResource::make($playback));
    }
}
