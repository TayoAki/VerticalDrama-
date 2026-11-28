<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\BallotController;
use App\Http\Controllers\Api\V1\BunnyWebhookController;
use App\Http\Controllers\Api\V1\ContinueWatchingController;
use App\Http\Controllers\Api\V1\DiscoverController;
use App\Http\Controllers\Api\V1\EpisodeVoteController;
use App\Http\Controllers\Api\V1\FeedController;
use App\Http\Controllers\Api\V1\LikeController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MyListController;
use App\Http\Controllers\Api\V1\PlaybackController;
use App\Http\Controllers\Api\V1\PushTokenController;
use App\Http\Controllers\Api\V1\RefreshPlusController;
use App\Http\Controllers\Api\V1\ReminderController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\RevenueCatWebhookController;
use App\Http\Controllers\Api\V1\SeriesController;
use App\Http\Controllers\Api\V1\SignInWithAppleController;
use App\Http\Controllers\Api\V1\SignOutController;
use App\Http\Controllers\Api\V1\ViewerController;
use App\Http\Controllers\Api\V1\WatchProgressController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('viewers', [ViewerController::class, 'store']);
    Route::post('webhooks/bunny', BunnyWebhookController::class);
    Route::post('webhooks/revenuecat', RevenueCatWebhookController::class);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [MeController::class, 'show']);
        Route::patch('me', [MeController::class, 'update']);
        Route::delete('me', [MeController::class, 'destroy']);
        // Each refresh calls RevenueCat with our secret key, so a Viewer gets a few a minute.
        Route::post('me/plus/refresh', RefreshPlusController::class)->middleware('throttle:10,1');
        Route::post('auth/apple', SignInWithAppleController::class)->middleware('throttle:10,1');
        Route::post('auth/sign-out', SignOutController::class);

        Route::get('discover', [DiscoverController::class, 'index']);
        Route::get('series/{series:slug}', [SeriesController::class, 'show']);

        Route::get('feed', [FeedController::class, 'index']);
        Route::post('episodes/{episode}/playback', [PlaybackController::class, 'store']);
        Route::put('episodes/{episode}/progress', [WatchProgressController::class, 'update']);

        Route::get('episodes/{episode}/vote', [EpisodeVoteController::class, 'show']);
        Route::post('votes/{vote}/ballots', [BallotController::class, 'store']);

        Route::put('episodes/{episode}/like', [LikeController::class, 'update']);
        Route::delete('episodes/{episode}/like', [LikeController::class, 'destroy']);
        Route::put('series/{series}/save', [MyListController::class, 'update']);
        Route::delete('series/{series}/save', [MyListController::class, 'destroy']);
        Route::get('my-list', [MyListController::class, 'index']);
        Route::get('continue-watching', [ContinueWatchingController::class, 'index']);
        Route::delete('continue-watching/{series}', [ContinueWatchingController::class, 'destroy']);

        Route::put('series/{series}/reminder', [ReminderController::class, 'update']);
        Route::delete('series/{series}/reminder', [ReminderController::class, 'destroy']);
        Route::put('push-tokens', [PushTokenController::class, 'update']);
        Route::delete('push-tokens/{token}', [PushTokenController::class, 'destroy']);
        Route::post('episodes/{episode}/reports', [ReportController::class, 'store'])->middleware('throttle:10,1');
    });
});
