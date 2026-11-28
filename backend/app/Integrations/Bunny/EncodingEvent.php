<?php

declare(strict_types=1);

namespace App\Integrations\Bunny;

use App\Domain\Catalogue\CutStatus;
use Carbon\CarbonImmutable;

/**
 * A Bunny webhook saying a video became playable or failed to encode.
 */
final readonly class EncodingEvent
{
    public function __construct(
        /** Stays the same when Bunny delivers the event again. */
        public string $eventId,
        public string $videoGuid,
        public CutStatus $status,
        /** When it happened, not when it was delivered. */
        public CarbonImmutable $occurredAt,
    ) {}
}
