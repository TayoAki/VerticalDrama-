<?php

declare(strict_types=1);

use App\Filament\Resources\Series\Pages\EditSeries;
use App\Jobs\SendGoLiveReminders;
use App\Models\PushToken;
use App\Models\Reminder;
use App\Models\Series;
use App\Models\User;
use App\Models\Viewer;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

/*
 * When Staff switch a Coming soon Series to Live in the CMS, every Viewer with
 * a Reminder on it gets a push on each of their devices.
 */

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->series = Series::factory()->comingSoon()->create(['slug' => 'family-business', 'title' => 'Family Business']);
});

/**
 * A Viewer with a Reminder on the test's Series, and a device for each token.
 */
function viewerWithReminder(string ...$tokens): Viewer
{
    $viewer = Viewer::factory()->create();
    Reminder::query()->create(['viewer_id' => $viewer->id, 'series_id' => test()->series->id]);
    foreach ($tokens as $token) {
        PushToken::factory()->for($viewer)->create(['token' => $token]);
    }

    return $viewer;
}

it('pushes “is Live” to every device of every Viewer with a Reminder when Staff publish the Series', function () {
    viewerWithReminder('ExponentPushToken[phone-a]', 'ExponentPushToken[tablet-a]');
    viewerWithReminder('ExponentPushToken[phone-b]');
    $withoutReminder = Viewer::factory()->create();
    PushToken::factory()->for($withoutReminder)->create(['token' => 'ExponentPushToken[phone-c]']);

    goLiveInTheCms($this->series);

    expect(pushedTokens())->toBe(['ExponentPushToken[phone-a]', 'ExponentPushToken[phone-b]', 'ExponentPushToken[tablet-a]']);
    $push = expoPush()->sentTo('ExponentPushToken[phone-b]');
    expect($push)->toHaveCount(1)
        ->and($push[0]->title)->toBe('Family Business is Live')
        ->and($push[0]->body)->toBe('Episode 1 is ready. Tap to start watching.')
        // The app opens /series/{slug} when it's tapped.
        ->and($push[0]->data)->toBe(['series_slug' => 'family-business']);
});

it('stops pushing to a device Expo says is gone, at once or in its receipt', function () {
    $viewer = viewerWithReminder('ExponentPushToken[uninstalled]', 'ExponentPushToken[turned-off]', 'ExponentPushToken[phone]');
    $theDuelist = Series::factory()->comingSoon()->create();
    Reminder::query()->create(['viewer_id' => $viewer->id, 'series_id' => $theDuelist->id]);
    expoPush()->uninstall('ExponentPushToken[uninstalled]');
    expoPush()->uninstallBeforeDelivery('ExponentPushToken[turned-off]');

    goLiveInTheCms($this->series);
    expect(pushedTokens())->toBe(['ExponentPushToken[phone]', 'ExponentPushToken[turned-off]'])
        ->and(expoPush()->refused())->toHaveCount(1);

    goLiveInTheCms($theDuelist);
    expect(pushedTokens())->toBe(['ExponentPushToken[phone]', 'ExponentPushToken[phone]', 'ExponentPushToken[turned-off]'])
        // Not even tried again.
        ->and(expoPush()->refused())->toHaveCount(1);
});

it('keeps the Reminders when Staff switch the Series back before the pushes go out', function () {
    $viewer = viewerWithReminder('ExponentPushToken[phone-a]');
    Queue::fake();
    goLiveInTheCms($this->series);
    Livewire::test(EditSeries::class, ['record' => $this->series->getRouteKey()])
        ->fillForm(['status' => 'coming_soon'])
        ->call('save')
        ->assertHasNoFormErrors();

    // The queue worker gets to the job only now.
    Queue::pushed(SendGoLiveReminders::class)->each(fn (SendGoLiveReminders $job) => app()->call([$job, 'handle']));

    expect(expoPush()->sent())->toBe([]);
    actingAsViewer($viewer);
    $this->getJson('/api/v1/series/family-business')->assertOk()->assertJsonPath('series.reminded', true);
});

it('pushes once: saving the Series again while it is Live sends nothing more', function () {
    viewerWithReminder('ExponentPushToken[phone-a]');
    goLiveInTheCms($this->series);

    Livewire::test(EditSeries::class, ['record' => $this->series->getRouteKey()])
        ->fillForm(['synopsis' => 'Sam and Dean take in a stray hunter.'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(pushedTokens())->toBe(['ExponentPushToken[phone-a]']);
});

it('pushes nothing while Staff edit a Series that stays Coming soon', function () {
    viewerWithReminder('ExponentPushToken[phone-a]');

    Livewire::test(EditSeries::class, ['record' => $this->series->getRouteKey()])
        ->fillForm(['title' => 'Family Business: Season 1', 'drops_at' => '2027-01-15 17:00:00'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(expoPush()->sent())->toBe([]);
});

it('uses each Reminder up: once the Series is Live the Viewer is no longer reminded, and a relaunch sends nothing', function () {
    $viewer = viewerWithReminder('ExponentPushToken[phone-a]');
    goLiveInTheCms($this->series);

    actingAsViewer($viewer);
    $this->getJson('/api/v1/series/family-business')->assertOk()->assertJsonPath('series.reminded', false);

    Livewire::test(EditSeries::class, ['record' => $this->series->getRouteKey()])
        ->fillForm(['status' => 'coming_soon'])
        ->call('save')
        ->assertHasNoFormErrors();
    goLiveInTheCms($this->series);

    expect(pushedTokens())->toBe(['ExponentPushToken[phone-a]']);
});
