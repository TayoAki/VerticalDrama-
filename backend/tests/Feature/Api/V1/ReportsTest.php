<?php

declare(strict_types=1);

use App\Models\Episode;
use App\Models\Series;

/*
 * POST /episodes/{id}/reports: a Viewer reports an Episode for intellectual
 * property, a character who looks under 18, adult content, "not for me" or
 * something else. Reports reach Staff's queue (tests/Feature/Admin/ReportsTest.php).
 */

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00:00');
    $this->series = Series::factory()->live()->create(['free_episode_count' => 7]);
});

it('takes a report on an Episode', function (string $reason) {
    $episode = Episode::factory()->for($this->series)->watchable()->create(['number' => 1]);
    actingAsViewer();

    $this->postJson("/api/v1/episodes/{$episode->id}/reports", ['reason' => $reason, 'details' => 'This is my story, posted on AO3 in 2019.'])
        ->assertCreated()
        ->assertJson(['report' => ['episode_id' => $episode->id, 'reason' => $reason, 'status' => 'open']]);
})->with(['intellectual_property', 'looks_under_18', 'adult_content', 'not_for_me', 'other']);

it('takes a report without details', function () {
    $episode = Episode::factory()->for($this->series)->watchable()->create(['number' => 1]);
    actingAsViewer();

    $this->postJson("/api/v1/episodes/{$episode->id}/reports", ['reason' => 'not_for_me'])->assertCreated();
});

it('takes a report on a Locked episode, which Viewers see in the feed', function () {
    $episode = Episode::factory()->for($this->series)->watchable()->create(['number' => 8]);
    actingAsViewer();

    $this->postJson("/api/v1/episodes/{$episode->id}/reports", ['reason' => 'intellectual_property'])->assertCreated();
});

it('refuses a report on an Episode nobody can see', function (array $attributes) {
    $episode = Episode::factory()->for($this->series)->watchable()->create(['number' => 1, ...$attributes]);
    actingAsViewer();

    $this->postJson("/api/v1/episodes/{$episode->id}/reports", ['reason' => 'adult_content'])->assertNotFound();
})->with([
    'before its Drop' => [['drops_at' => '2026-12-02 12:00:00']],
    'taken down' => [['taken_down_at' => '2026-12-01 11:00:00']],
]);

it('only takes the listed reasons, and details up to 1000 characters', function (array $body, string $field) {
    $episode = Episode::factory()->for($this->series)->watchable()->create(['number' => 1]);
    actingAsViewer();

    $this->postJson("/api/v1/episodes/{$episode->id}/reports", $body)->assertJsonValidationErrors($field);
})->with([
    'no reason' => [[], 'reason'],
    'another reason' => [['reason' => 'spam'], 'reason'],
    'long details' => [['reason' => 'other', 'details' => str_repeat('a', 1001)], 'details'],
]);

it('requires a Viewer token', function () {
    $episode = Episode::factory()->for($this->series)->watchable()->create(['number' => 1]);

    $this->postJson("/api/v1/episodes/{$episode->id}/reports", ['reason' => 'other'])->assertUnauthorized();
});
