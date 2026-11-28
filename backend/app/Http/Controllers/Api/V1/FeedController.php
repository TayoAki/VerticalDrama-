<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Watching\Feed;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\FeedRequest;
use App\Http\Resources\V1\FeedItemResource;
use App\Models\Viewer;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

final class FeedController extends Controller
{
    public function index(FeedRequest $request, #[CurrentUser('sanctum')] Viewer $viewer, Feed $feed): JsonResponse
    {
        return response()->json([
            'items' => FeedItemResource::collection($feed->for($viewer, $request->fromEpisode())),
        ]);
    }
}
