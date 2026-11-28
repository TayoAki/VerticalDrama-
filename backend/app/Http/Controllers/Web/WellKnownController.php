<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Links\AppLinks;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * The files iOS and Android fetch before they let the app open this site's
 * links. Both must answer 200 with JSON directly: Apple's CDN doesn't follow
 * redirects.
 */
final class WellKnownController extends Controller
{
    public function appleAppSiteAssociation(AppLinks $links): JsonResponse
    {
        return $this->json($links->appleAppSiteAssociation());
    }

    public function assetLinks(AppLinks $links): JsonResponse
    {
        return $this->json($links->assetLinks());
    }

    /**
     * @param  array<array-key, mixed>|null  $file
     */
    private function json(?array $file): JsonResponse
    {
        abort_if($file === null, 404);

        return response()->json($file, options: JSON_UNESCAPED_SLASHES);
    }
}
