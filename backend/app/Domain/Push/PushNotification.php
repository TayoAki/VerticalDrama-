<?php

declare(strict_types=1);

namespace App\Domain\Push;

use App\Models\Episode;
use App\Models\Series;

/**
 * What a push says, and what it opens when tapped. The app routes on `data`:
 * `series_slug` opens the Series page, `episode_id` opens the feed at it.
 */
final readonly class PushNotification
{
    /**
     * @param  array<string, string|int>  $data
     */
    public function __construct(
        public string $title,
        public string $body,
        public array $data,
    ) {}

    /** For Viewers with a Reminder on a Series that just went Live. */
    public static function seriesIsLive(Series $series): self
    {
        return new self(
            title: "{$series->title} is Live",
            body: 'Episode 1 is ready. Tap to start watching.',
            data: ['series_slug' => $series->slug],
        );
    }

    /** For Viewers with a Ballot in a Vote, once the Episode that resolves it Drops. */
    public static function endingDropped(Episode $episode): self
    {
        return new self(
            title: 'Your ending dropped',
            body: "{$episode->series->title} EP {$episode->number} is out. See if your pick won.",
            data: ['episode_id' => $episode->id],
        );
    }
}
