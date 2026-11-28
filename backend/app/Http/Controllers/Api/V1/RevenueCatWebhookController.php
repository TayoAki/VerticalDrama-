<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Plus\RecordPlusEvent;
use App\Http\Controllers\Controller;
use App\Integrations\RevenueCat\RevenueCatUnavailable;
use App\Integrations\RevenueCat\RevenueCatWebhook;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * POST /api/v1/webhooks/revenuecat: RevenueCat's events for every Viewer's Plus.
 * RevenueCat treats anything but a 200 as a failure and retries it.
 */
final class RevenueCatWebhookController extends Controller
{
    public function __invoke(Request $request, RevenueCatWebhook $webhook, RecordPlusEvent $recordPlusEvent): Response
    {
        abort_unless($webhook->isAuthorized($request), 401);

        $event = $webhook->event($request->json()->all());
        abort_if($event === null, 400, 'Not a RevenueCat webhook event.');

        try {
            $recordPlusEvent($event);
        } catch (RevenueCatUnavailable) {
            abort(503, 'Couldn’t reach RevenueCat’s API. Retry later.');
        }

        return response()->noContent(200);
    }
}
