<?php

declare(strict_types=1);

use App\Filament\Resources\Reports\Pages\ListReports;
use App\Filament\Resources\Series\Pages\EditSeries;
use App\Filament\Resources\Series\RelationManagers\EpisodesRelationManager;
use App\Models\Episode;
use App\Models\Report;
use App\Models\Series;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

/*
 * Staff work the reports queue: Viewers' reports arrive from the app, Staff
 * filter them, resolve or dismiss them, and take an Episode down. What
 * Viewers then get is checked through the API and the web, as they'd see it.
 */

beforeEach(function () {
    // Nothing here uploads files, so the clock can be frozen.
    $this->travelTo('2026-12-01 12:00:00');
    $this->staff = User::factory()->create(['name' => 'Jo Staff']);
    $this->actingAs($this->staff);
    $this->series = Series::factory()->live()->create(['title' => 'Miss Malfoid', 'slug' => 'miss-malfoid']);
    $this->episode = Episode::factory()->for($this->series)->watchable()->create(['number' => 1, 'title' => 'Accident #1']);
});

/**
 * A new Viewer reports the Episode from the app, and the report it made.
 */
function reportFromTheApp(Episode $episode, string $reason, ?string $details = null): Report
{
    actingAsViewer();
    $id = test()->postJson("/api/v1/episodes/{$episode->id}/reports", ['reason' => $reason, 'details' => $details])
        ->assertCreated()
        ->json('report.id');

    return Report::query()->findOrFail($id);
}

/** What a new Viewer gets asking to play the Episode. */
function playbackStatus(Episode $episode): int
{
    actingAsViewer();

    return test()->postJson("/api/v1/episodes/{$episode->id}/playback")->status();
}

it('puts a Viewer’s report in Staff’s queue', function () {
    $report = reportFromTheApp($this->episode, 'intellectual_property', 'This is my fic from AO3, posted in 2019.');

    Livewire::test(ListReports::class)->assertCanSeeTableRecords([$report]);
    $this->get('/admin/reports')->assertOk()
        ->assertSee('Miss Malfoid · EP 1')
        ->assertSee('Accident #1')
        ->assertSee('Intellectual property')
        ->assertSee('This is my fic from AO3, posted in 2019.');
});

it('shows open reports first and filters them by reason and status', function () {
    $ip = reportFromTheApp($this->episode, 'intellectual_property');
    $notForMe = reportFromTheApp($this->episode, 'not_for_me');
    $dismissed = Report::factory()->for($this->episode)->create(['status' => 'dismissed']);

    Livewire::test(ListReports::class)
        ->assertCanSeeTableRecords([$ip, $notForMe])
        ->assertCanNotSeeTableRecords([$dismissed])
        ->filterTable('reason', 'intellectual_property')
        ->assertCanSeeTableRecords([$ip])
        ->assertCanNotSeeTableRecords([$notForMe])
        ->removeTableFilters()
        ->filterTable('status', 'dismissed')
        ->assertCanSeeTableRecords([$dismissed])
        ->assertCanNotSeeTableRecords([$ip, $notForMe]);
});

it('resolves or dismisses a report, leaving the Episode up', function (string $action, string $status) {
    $report = reportFromTheApp($this->episode, 'adult_content');

    Livewire::test(ListReports::class)
        ->callAction(TestAction::make($action)->table($report))
        ->assertHasNoActionErrors()
        ->assertCanNotSeeTableRecords([$report])
        ->filterTable('status', $status)
        ->assertCanSeeTableRecords([$report])
        ->assertTableColumnStateSet('resolver.name', 'Jo Staff', $report)
        ->assertActionHidden(TestAction::make($action)->table($report));

    expect(playbackStatus($this->episode))->toBe(200);
})->with([
    'resolve' => ['resolve', 'resolved'],
    'dismiss' => ['dismiss', 'dismissed'],
]);

it('takes the Episode down from a report, so playback answers 404', function () {
    $report = reportFromTheApp($this->episode, 'looks_under_18');
    $another = reportFromTheApp($this->episode, 'adult_content');
    expect(playbackStatus($this->episode))->toBe(200);

    Livewire::test(ListReports::class)
        ->callAction(TestAction::make('takeDown')->table($report))
        ->assertHasNoActionErrors()
        // Every open report on the Episode is resolved with it.
        ->assertCanNotSeeTableRecords([$report, $another])
        ->filterTable('status', 'resolved')
        ->assertCanSeeTableRecords([$report, $another])
        ->assertActionHidden(TestAction::make('takeDown')->table($report));

    expect(playbackStatus($this->episode))->toBe(404);
    $this->get('/s/miss-malfoid/e/1')->assertNotFound();
    $this->postJson("/api/v1/episodes/{$this->episode->id}/reports", ['reason' => 'other'])->assertNotFound();
});

it('puts a taken-down Episode back up from its Series', function () {
    $report = reportFromTheApp($this->episode, 'intellectual_property');
    Livewire::test(ListReports::class)->callAction(TestAction::make('takeDown')->table($report));

    Livewire::test(EpisodesRelationManager::class, ['ownerRecord' => $this->series, 'pageClass' => EditSeries::class])
        ->assertTableColumnStateSet('taken_down', 'Taken down', $this->episode)
        ->callAction(TestAction::make('putBackUp')->table($this->episode))
        ->assertHasNoActionErrors()
        ->assertActionHidden(TestAction::make('putBackUp')->table($this->episode));

    expect(playbackStatus($this->episode))->toBe(200);
});
