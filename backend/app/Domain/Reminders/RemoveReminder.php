<?php

declare(strict_types=1);

namespace App\Domain\Reminders;

use App\Models\Reminder;
use App\Models\Series;
use App\Models\Viewer;

/**
 * Removes a Viewer's Reminder on a Series, if they have one.
 */
final class RemoveReminder
{
    public function __invoke(Viewer $viewer, Series $series): void
    {
        Reminder::query()->whereBelongsTo($viewer)->whereBelongsTo($series)->delete();
    }
}
