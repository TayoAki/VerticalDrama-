<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Access\EpisodeUnavailable;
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
    public function show(Request $request, Series $series, int $number, OpenLandingPage $openLandingPage): Response
    {
        try {
            $page = $openLandingPage($series, $number, $request->userAgent());
        } catch (EpisodeUnavailable) {
            abort(404);
        }

        return response()
            ->view('landing.episode', ['page' => $page])
            // The page differs by device, so a cache must not share it across them.
            ->header('Vary', 'User-Agent');
    }
}
