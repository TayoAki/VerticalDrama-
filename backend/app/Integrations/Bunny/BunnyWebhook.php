<?php

declare(strict_types=1);

namespace App\Integrations\Bunny;

use App\Domain\Catalogue\CutStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Reads Bunny Stream's video webhooks (https://bunny.net/docs/stream/webhooks).
 * It runs no network calls, so tests use it as it is and sign their own bodies.
 */
final readonly class BunnyWebhook
{
    public function __construct(private ?string $readOnlyApiKey) {}

    /**
     * Whether the library signed this request: `X-BunnyStream-Signature` is the
     * lowercase hex HMAC-SHA256 of the raw body, keyed with the library's
     * Read-Only API key (signature version v1).
     */
    public function isSigned(Request $request): bool
    {
        if (blank($this->readOnlyApiKey)
            || $request->header('X-BunnyStream-Signature-Version') !== 'v1'
            || $request->header('X-BunnyStream-Signature-Algorithm') !== 'hmac-sha256') {
            return false;
        }

        $expected = hash_hmac('sha256', $request->getContent(), $this->readOnlyApiKey);

        return hash_equals($expected, (string) $request->header('X-BunnyStream-Signature'));
    }

    /**
     * The Cut status a signed webhook body reports, or null when the event
     * doesn't change whether a video can play (queued, encoding, captions…)
     * or concerns a live stream.
     */
    public function encodingEvent(string $body): ?EncodingEvent
    {
        $payload = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
        if ($payload['IsLiveStreamWebhook'] ?? false) {
            return null;
        }

        // Webhook statuses: 3 finished, 4 one resolution finished (the first one
        // makes the video playable), 5 failed. The Get Video API numbers differ.
        $status = match ($payload['Status']) {
            3, 4 => CutStatus::Ready,
            5 => CutStatus::Failed,
            default => null,
        };

        return $status === null ? null : new EncodingEvent(
            eventId: (string) $payload['EventId'],
            videoGuid: (string) $payload['VideoGuid'],
            status: $status,
            occurredAt: CarbonImmutable::parse($payload['Timestamp']),
        );
    }
}
