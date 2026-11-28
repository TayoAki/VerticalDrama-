<?php

declare(strict_types=1);

use App\Models\Series;

/*
 * Reminders: PUT|DELETE /series/{id}/reminder. A Viewer sets one on a Coming
 * soon Series to be notified when it goes Live, and sees it as `reminded` on
 * the Series' cards and page.
 */

it('sets a Reminder on a Coming soon Series, which its page then shows', function () {
    $series = Series::factory()->comingSoon()->create(['slug' => 'family-business']);
    actingAsViewer();

    $this->putJson("/api/v1/series/{$series->id}/reminder")->assertOk()->assertExactJson(['reminded' => true]);

    $this->getJson('/api/v1/series/family-business')->assertOk()->assertJsonPath('series.reminded', true);
});

it('keeps one Reminder however often it is set, and removes it however often it is removed', function () {
    $series = Series::factory()->comingSoon()->create(['slug' => 'family-business']);
    actingAsViewer();

    $this->putJson("/api/v1/series/{$series->id}/reminder")->assertOk()->assertExactJson(['reminded' => true]);
    $this->putJson("/api/v1/series/{$series->id}/reminder")->assertOk()->assertExactJson(['reminded' => true]);
    $this->getJson('/api/v1/series/family-business')->assertJsonPath('series.reminded', true);

    $this->deleteJson("/api/v1/series/{$series->id}/reminder")->assertOk()->assertExactJson(['reminded' => false]);
    $this->getJson('/api/v1/series/family-business')->assertJsonPath('series.reminded', false);
    $this->deleteJson("/api/v1/series/{$series->id}/reminder")->assertOk()->assertExactJson(['reminded' => false]);
});

it('sets no Reminder on a Live Series, which there is nothing to wait for', function () {
    $series = Series::factory()->live()->create(['slug' => 'miss-malfoid']);
    actingAsViewer();

    $this->putJson("/api/v1/series/{$series->id}/reminder")->assertOk()->assertExactJson(['reminded' => false]);

    $this->getJson('/api/v1/series/miss-malfoid')->assertJsonPath('series.reminded', false);
});

it('answers 401 without a Viewer, and 404 for a Series that does not exist', function () {
    $series = Series::factory()->comingSoon()->create();
    $this->putJson("/api/v1/series/{$series->id}/reminder")->assertUnauthorized();

    actingAsViewer();
    $this->putJson('/api/v1/series/999/reminder')->assertNotFound();
    $this->deleteJson('/api/v1/series/999/reminder')->assertNotFound();
});

it('shows each Viewer only their own Reminders in Discover', function () {
    $familyBusiness = Series::factory()->comingSoon()->create(['slug' => 'family-business']);
    Series::factory()->comingSoon()->create(['slug' => 'the-duelist']);
    $someoneElse = actingAsViewer();
    $this->putJson("/api/v1/series/{$familyBusiness->id}/reminder")->assertOk();

    actingAsViewer();
    expect(remindedInDiscover())->toBe(['family-business' => false, 'the-duelist' => false]);
    $this->putJson("/api/v1/series/{$familyBusiness->id}/reminder")->assertOk();
    expect(remindedInDiscover())->toBe(['family-business' => true, 'the-duelist' => false]);

    actingAsViewer($someoneElse);
    expect(remindedInDiscover())->toBe(['family-business' => true, 'the-duelist' => false]);
});

/**
 * Each Discover card's `reminded`, by slug, as the signed-in Viewer sees it.
 *
 * @return array<string, bool>
 */
function remindedInDiscover(): array
{
    return collect(test()->getJson('/api/v1/discover')->assertOk()->json('sections'))
        ->flatMap(fn (array $section) => $section['series'])
        ->mapWithKeys(fn (array $card) => [$card['slug'] => $card['reminded']])
        ->sortKeys()
        ->all();
}
