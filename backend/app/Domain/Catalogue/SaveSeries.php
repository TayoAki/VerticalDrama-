<?php

declare(strict_types=1);

namespace App\Domain\Catalogue;

use App\Jobs\SendGoLiveReminders;
use App\Models\Series;

/**
 * Creates or updates a Series, from the CMS and the seeders.
 *
 * Every character in every Series must be 18 or older, so a Series can only
 * be Live once Staff have confirmed it. The confirmation is remembered (with
 * its time) until Staff untick it.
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
     * @throws AdultCharactersNotConfirmed when the Series would be Live without the confirmation
     */
    public function __invoke(Series $series, array $attributes, bool $adultCharactersConfirmed): Series
    {
        $series->fill($attributes);

        if (! $adultCharactersConfirmed) {
            $series->adult_characters_confirmed_at = null;
        } elseif ($series->adult_characters_confirmed_at === null) {
            $series->adult_characters_confirmed_at = now()->toImmutable();
        }

        if ($series->isLive() && $series->adult_characters_confirmed_at === null) {
            throw new AdultCharactersNotConfirmed;
        }

        // A new Series has no Reminders yet, so only an existing one going Live notifies anyone.
        $goesLive = $series->exists && $series->isLive() && $series->isDirty('status');

        $series->save();

        if ($goesLive) {
            SendGoLiveReminders::dispatch($series)->afterCommit();
        }

        return $series;
    }
}
