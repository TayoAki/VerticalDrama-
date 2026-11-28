<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Catalogue\RecordEncodingEvent;
use App\Http\Controllers\Controller;
use App\Integrations\Bunny\BunnyWebhook;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * POST /api/v1/webhooks/bunny: Bunny Stream's encoding progress for our videos.
 */
final class BunnyWebhookController extends Controller
{
    public function __invoke(Request $request, BunnyWebhook $webhook, RecordEncodingEvent $recordEncodingEvent): Response
    {
        abort_unless($webhook->isSigned($request), 401);

        $event = $webhook->encodingEvent($request->getContent());
        if ($event !== null) {
            $recordEncodingEvent($event);
        }

        return response()->noContent();
    }
}
