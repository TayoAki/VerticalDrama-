<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Access\NoEpisodeAccess;
use App\Domain\Watching\RecordProgress;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SaveProgressRequest;
use App\Models\Episode;
use App\Models\Viewer;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response;

final class WatchProgressController extends Controller
{
    public function update(SaveProgressRequest $request, Episode $episode, #[CurrentUser('sanctum')] Viewer $viewer, RecordProgress $recordProgress): Response
    {
        try {
            $recordProgress($viewer, $episode, $request->positionSeconds(), $request->completed());
        } catch (NoEpisodeAccess) {
            abort(403);
        }

        return response()->noContent();
    }
}
