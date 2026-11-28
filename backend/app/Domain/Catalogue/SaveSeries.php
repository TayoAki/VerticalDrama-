<?php

declare(strict_types=1);

namespace App\Domain\Catalogue;

use App\Jobs\SendGoLiveReminders;
use App\Models\Series;
use Carbon\CarbonImmutable;

/**
 * Creates or updates a Series, from the CMS and the seeders.
 *
 * A Series can only be Live once Staff have confirmed two things, each
 * remembered (with its time) until Staff untick it:
 * - every character in it is 18 or older;
 * - it includes AI-generated content (flow 21), which the fan-fiction notice
 *   on every Series page tells Viewers.
 *
 * When a Coming soon Series goes Live, everyone with a Reminder on it gets a
 * push (`SendGoLiveReminders`). Saving a Series that is already Live sends
 * nothing.
 */
final class SaveSeries
{
    /**
     * @param  array<string, mixed>  $attributes  the Series' own fields
     *
     * @throws AdultCharactersNotConfirmed when the Series would be Live without the 18+ confirmation
     * @throws AiGenerationNotDisclosed when the Series would be Live without the AI-generated disclosure
     */
    public function __invoke(Series $series, array $attributes, bool $adultCharactersConfirmed, bool $aiGeneratedDisclosed = false): Series
    {
        $series->fill($attributes);
        $series->adult_characters_confirmed_at = self::confirmedAt($series->adult_characters_confirmed_at, $adultCharactersConfirmed);
        $series->ai_generated_disclosed_at = self::confirmedAt($series->ai_generated_disclosed_at, $aiGeneratedDisclosed);

        if ($series->isLive() && $series->adult_characters_confirmed_at === null) {
            throw new AdultCharactersNotConfirmed;
        }
        if ($series->isLive() && $series->ai_generated_disclosed_at === null) {
            throw new AiGenerationNotDisclosed;
        }

        // A new Series has no Reminders yet, so only an existing one going Live notifies anyone.
        $goesLive = $series->exists && $series->isLive() && $series->isDirty('status');

        $series->save();

        if ($goesLive) {
            SendGoLiveReminders::dispatch($series)->afterCommit();
        }

        return $series;
    }

    /** A confirmation's time: kept while it stays ticked, now when it's newly ticked, null once unticked. */
    private static function confirmedAt(?CarbonImmutable $confirmedAt, bool $confirmed): ?CarbonImmutable
    {
        return $confirmed ? $confirmedAt ?? now()->toImmutable() : null;
    }
}
