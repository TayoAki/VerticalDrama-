<?php

declare(strict_types=1);

namespace App\Domain\Catalogue;

use App\Integrations\Bunny\EncodingEvent;
use App\Models\Cut;
use Illuminate\Support\Facades\Cache;

/**
 * Applies a Bunny encoding event to the Cuts that use its video.
 *
 * Bunny retries a webhook for about four hours and may deliver events out of
 * order, so each event is applied once (by EventId) and never over a newer
 * status change.
 */
final class RecordEncodingEvent
{
    /** How long a delivered EventId is remembered: longer than Bunny keeps retrying. */
    private const int REMEMBER_EVENTS_FOR_HOURS = 24;

    public function __invoke(EncodingEvent $event): void
    {
        $seen = "bunny-event:{$event->eventId}";
        if (Cache::has($seen)) {
            return;
        }

        Cut::query()
            ->where('bunny_video_id', $event->videoGuid)
            ->get()
            ->reject(fn (Cut $cut) => $cut->status_changed_at?->isAfter($event->occurredAt) ?? false)
            ->each(fn (Cut $cut) => $cut->update([
                'status' => $event->status,
                'status_changed_at' => $event->occurredAt,
            ]));

        Cache::put($seen, true, now()->addHours(self::REMEMBER_EVENTS_FOR_HOURS));
    }
}
