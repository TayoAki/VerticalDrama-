<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Domain\Push\NotifyViewers;
use App\Domain\Push\PushNotification;
use App\Models\Reminder;
use App\Models\Series;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Tells every Viewer with a Reminder on a Series that it is Live, then deletes
 * those Reminders: each has done its job. They go in batches, each deleted as
 * soon as it is sent, so a retry after a failure only sends what's left.
 *
 * `SaveSeries` dispatches it when a Series goes from Coming soon to Live.
 */
final class SendGoLiveReminders implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public const int VIEWERS_PER_BATCH = 100;

    public int $tries = 3;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Series $series) {}

    public function handle(NotifyViewers $notifyViewers): void
    {
        // Staff may have switched it back before the job ran: keep the Reminders for the real launch.
        if (! $this->series->refresh()->isLive()) {
            return;
        }

        $notification = PushNotification::seriesIsLive($this->series);
        $this->series->reminders()->chunkById(self::VIEWERS_PER_BATCH, function (Collection $reminders) use ($notifyViewers, $notification) {
            $notifyViewers($notification, $reminders->pluck('viewer_id')->all());
            Reminder::query()->whereKey($reminders->modelKeys())->delete();
        });
    }

    /** One job per Series at a time: Staff switching it Live twice in a row can't send twice. */
    public function uniqueId(): string
    {
        return (string) $this->series->id;
    }
}
