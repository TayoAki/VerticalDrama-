<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Reminders\RemoveReminder;
use App\Domain\Reminders\SetReminder;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\RemindedResource;
use App\Models\Series;
use App\Models\Viewer;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

final class ReminderController extends Controller
{
    public function update(Series $series, #[CurrentUser('sanctum')] Viewer $viewer, SetReminder $setReminder): JsonResponse
    {
        return response()->json(RemindedResource::make($setReminder($viewer, $series)));
    }

    public function destroy(Series $series, #[CurrentUser('sanctum')] Viewer $viewer, RemoveReminder $removeReminder): JsonResponse
    {
        $removeReminder($viewer, $series);

        return response()->json(RemindedResource::make(false));
    }
}
