<?php

declare(strict_types=1);

namespace App\Domain\Reminders;

use App\Models\Reminder;
use App\Models\Series;
use App\Models\Viewer;

/**
 * Sets a Viewer's Reminder on a Coming soon Series. Idempotent: setting it
 * twice keeps one.
 *
 * A Live Series has nothing to wait for, so it gets no Reminder. The API
 * contract gives this endpoint no error status, so that is not an error
 * either: the answer just says the Viewer isn't reminded.
 */
final class SetReminder
{
    /**
     * @return bool whether the Viewer now has a Reminder on the Series
     */
    public function __invoke(Viewer $viewer, Series $series): bool
    {
        if ($series->isLive()) {
            return false;
        }

        Reminder::query()->createOrFirst(['viewer_id' => $viewer->id, 'series_id' => $series->id]);

        return true;
    }
}
