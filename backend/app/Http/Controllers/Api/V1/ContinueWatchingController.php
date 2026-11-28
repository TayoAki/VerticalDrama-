<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Watching\ContinueWatching;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ContinueWatchingItemResource;
use App\Models\Series;
use App\Models\Viewer;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final class ContinueWatchingController extends Controller
{
    public function index(#[CurrentUser('sanctum')] Viewer $viewer, ContinueWatching $continueWatching): JsonResponse
    {
        return response()->json(['items' => ContinueWatchingItemResource::collection($continueWatching->for($viewer))]);
    }

    public function destroy(Series $series, #[CurrentUser('sanctum')] Viewer $viewer, ContinueWatching $continueWatching): Response
    {
        $continueWatching->remove($viewer, $series);

        return response()->noContent();
    }
}
