<?php

declare(strict_types=1);

use App\Filament\Resources\Viewers\Pages\ListViewers;
use App\Models\User;
use App\Models\Viewer;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

/*
 * The Viewers lookup: Staff paste a Viewer's id (from a support email, or
 * RevenueCat's customer page) and see whether they have Plus, whether they
 * signed in with Apple, and when the account began and was deleted. It's
 * read-only: Plus comes from RevenueCat, and accounts are the Viewers' own.
 */

beforeEach(function () {
    // Nothing here uploads files, so the clock can be frozen.
    $this->travelTo('2026-12-01 12:00:00');
    $this->actingAs(User::factory()->create());
});

it('finds a Viewer by id and shows their Plus, Apple sign-in and dates', function () {
    $subscriber = Viewer::factory()->signedInWithApple()
        ->plusUntil(CarbonImmutable::parse('2026-12-08 12:00:00'))
        ->create(['created_at' => '2026-11-20 09:30:00']);
    $other = Viewer::factory()->create();

    $page = Livewire::test(ListViewers::class)
        ->searchTable($subscriber->id)
        ->assertCanSeeTableRecords([$subscriber])
        ->assertCanNotSeeTableRecords([$other])
        ->assertTableColumnStateSet('plus', 'Plus', $subscriber)
        ->assertTableColumnStateSet('signed_in', 'Yes', $subscriber);

    $page->assertSee($subscriber->id)
        ->assertSee('Until Dec 8, 2026')
        ->assertSee('Nov 20, 2026');
});

it('says when a Viewer’s Plus ended, and when one never had it', function () {
    $lapsed = Viewer::factory()->plusUntil(now()->subDay(), willRenew: false)->create();
    $never = Viewer::factory()->create();

    Livewire::test(ListViewers::class)
        ->assertTableColumnStateSet('plus', 'Ended', $lapsed)
        ->assertTableColumnStateSet('plus', 'None', $never)
        ->assertTableColumnStateSet('signed_in', 'No', $never);
});

it('finds a deleted Viewer too, with when they deleted their account', function () {
    $deleted = Viewer::factory()->create();
    $this->travelTo('2026-12-03 08:00:00');
    $deleted->delete();

    Livewire::test(ListViewers::class)
        ->searchTable($deleted->id)
        ->assertCanSeeTableRecords([$deleted])
        ->assertSee('Dec 3, 2026');
});

it('finds nobody for text that isn’t a Viewer id', function () {
    $viewer = Viewer::factory()->create();

    Livewire::test(ListViewers::class)
        ->searchTable(substr($viewer->id, 0, 8))
        ->assertCanNotSeeTableRecords([$viewer]);
});

it('is read-only', function () {
    $viewer = Viewer::factory()->create();

    Livewire::test(ListViewers::class)
        ->assertActionDoesNotExist('create')
        ->assertActionDoesNotExist(TestAction::make('edit')->table($viewer))
        ->assertActionDoesNotExist(TestAction::make('delete')->table($viewer));
    $this->get('/admin/viewers/create')->assertNotFound();
    $this->get("/admin/viewers/{$viewer->id}/edit")->assertNotFound();
});

it('is in the CMS for Staff', function () {
    $this->get('/admin/viewers')->assertOk()->assertSee('Viewers');
});
