<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Access\EpisodeUnavailable;
use App\Domain\Links\AppLinks;
use App\Domain\Links\Device;
use App\Domain\Watching\OpenLandingPage;
use App\Http\Controllers\Controller;
use App\Models\Series;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * GET /s/{slug}/e/{number}: the web landing page an Episode link opens when
 * the app isn't installed (flow 14).
 */
final class LandingPageController extends Controller
{
    public function show(Request $request, Series $series, int $number, OpenLandingPage $openLandingPage, AppLinks $links): Response
    {
        try {
            $page = $openLandingPage($series, $number);
        } catch (EpisodeUnavailable) {
            abort(404);
        }

        $device = Device::fromUserAgent($request->userAgent());

        return response()
            ->view('landing.episode', [
                'page' => $page,
                'episode' => $page->episode,
                'series' => $page->episode->series,
                'device' => $device,
                'link' => $links->episodeLink($page->episode),
                'continueUrl' => $links->continueUrl($page->episode, $device),
                'appStoreId' => $links->appStoreId(),
                'pixelId' => config('services.meta.pixel_id') ?: null,
            ])
            // The page differs by device, so a cache must not share it across them.
            ->header('Vary', 'User-Agent');
    }
}
