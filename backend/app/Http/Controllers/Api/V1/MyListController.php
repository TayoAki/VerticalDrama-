<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Engagement\MyList;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\SavedResource;
use App\Http\Resources\V1\SeriesCardResource;
use App\Models\Series;
use App\Models\Viewer;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

final class MyListController extends Controller
{
    public function index(#[CurrentUser('sanctum')] Viewer $viewer, MyList $myList): JsonResponse
    {
        return response()->json(['series' => SeriesCardResource::collection($myList->of($viewer))]);
    }

    /** PUT /series/{id}/save */
    public function update(Series $series, #[CurrentUser('sanctum')] Viewer $viewer, MyList $myList): JsonResponse
    {
        $myList->add($viewer, $series);

        return response()->json(SavedResource::make(true));
    }

    /** DELETE /series/{id}/save */
    public function destroy(Series $series, #[CurrentUser('sanctum')] Viewer $viewer, MyList $myList): JsonResponse
    {
        $myList->remove($viewer, $series);

        return response()->json(SavedResource::make(false));
    }
}
