<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Domain\Push\NotifyViewers;
use App\Domain\Push\PushNotification;
use App\Models\Ballot;
use App\Models\Vote;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Tells everyone with a Ballot in a Vote that the Episode resolving it has
 * Dropped, then marks the Vote notified. `votes:notify-ending-dropped` queues
 * it every minute for each Vote that is due, so it must send once only: it is
 * unique per Vote while queued or running, and does nothing for a Vote
 * already notified.
 */
final class SendEndingDropped implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public const int VIEWERS_PER_BATCH = 100;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Vote $vote) {}

    public function handle(NotifyViewers $notifyViewers): void
    {
        $this->vote->refresh();
        if ($this->vote->voters_notified_at !== null || $this->vote->resolvedByEpisode === null) {
            return;
        }

        $notification = PushNotification::endingDropped($this->vote->resolvedByEpisode->load('series'));
        $this->vote->ballots()->select(['id', 'viewer_id'])->chunkById(self::VIEWERS_PER_BATCH, function (Collection $ballots) use ($notifyViewers, $notification) {
            $notifyViewers($notification, $ballots->map(fn (Ballot $ballot) => $ballot->viewer_id)->all());
        });

        $this->vote->forceFill(['voters_notified_at' => now()])->save();
    }

    public function uniqueId(): string
    {
        return (string) $this->vote->id;
    }
}
