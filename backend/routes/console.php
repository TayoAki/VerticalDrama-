<?php

declare(strict_types=1);

use App\Domain\Votes\DroppedEndings;
use App\Jobs\SendEndingDropped;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('votes:notify-ending-dropped', function (DroppedEndings $endings) {
    foreach ($endings->due() as $vote) {
        SendEndingDropped::dispatch($vote);
    }
})->purpose('Queue "Your ending dropped" pushes for Votes whose resolving Episode has Dropped');

// An Episode Drops at its `drops_at`, with no save to hook into, so this looks every minute.
// Laravel Cloud runs the scheduler only with the App cluster's Scheduler toggle on (docs/deploy.md).
Schedule::command('votes:notify-ending-dropped')->everyMinute()->withoutOverlapping()->onOneServer();
