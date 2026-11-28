<?php

declare(strict_types=1);

use App\Models\Episode;
use App\Models\Series;
use App\Models\Vote;

/*
 * DELETE /me: a Viewer deletes their account from Settings (App Store rule
 * 5.1.1(v)). The Viewer is soft-deleted and anonymised, their tokens stop
 * working and their own data goes. Ballots stay counted.
 */

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00:00');
    $this->series = Series::factory()->live()->create();
    $this->episode = Episode::factory()->for($this->series)->watchable()->create(['number' => 1]);
});

/**
 * Registers an install.
 *
 * @return array{id: string, token: string}
 */
function installForDeleting(?string $installId = null): array
{
    $registration = withViewerToken(null)
        ->postJson('/api/v1/viewers', ['install_id' => $installId ?? fake()->uuid(), 'platform' => 'ios'])
        ->assertCreated();

    return ['id' => $registration->json('viewer.id'), 'token' => $registration->json('token')];
}

it('deletes the account, and its token stops working', function () {
    $phone = installForDeleting();

    withViewerToken($phone['token'])->deleteJson('/api/v1/me')->assertNoContent();

    withViewerToken($phone['token'])->getJson('/api/v1/me')->assertUnauthorized();
});

it('signs the account out on every phone', function () {
    $firstPhone = installForDeleting();
    withViewerToken($firstPhone['token'])->postJson('/api/v1/auth/apple', ['identity_token' => appleId()->tokenFor('001234.abcdef')])->assertOk();
    $secondPhone = withViewerToken(installForDeleting()['token'])
        ->postJson('/api/v1/auth/apple', ['identity_token' => appleId()->tokenFor('001234.abcdef')])
        ->assertJsonPath('viewer.id', $firstPhone['id'])
        ->json('token');

    withViewerToken($secondPhone)->deleteJson('/api/v1/me')->assertNoContent();

    withViewerToken($firstPhone['token'])->getJson('/api/v1/me')->assertUnauthorized();
});

it('lets the install start again as a new anonymous Viewer', function () {
    $installId = fake()->uuid();
    $phone = installForDeleting($installId);
    withViewerToken($phone['token'])->deleteJson('/api/v1/me')->assertNoContent();

    $again = installForDeleting($installId);

    expect($again['id'])->not->toBe($phone['id']);
    withViewerToken($again['token'])->getJson('/api/v1/me')->assertJsonPath('viewer.signed_in', false);
});

it('frees the Apple identity, so signing in with it again starts a new account', function () {
    $phone = installForDeleting();
    withViewerToken($phone['token'])->postJson('/api/v1/auth/apple', ['identity_token' => appleId()->tokenFor('001234.abcdef')])->assertOk();
    withViewerToken($phone['token'])->putJson("/api/v1/series/{$this->series->id}/save")->assertOk();
    withViewerToken($phone['token'])->deleteJson('/api/v1/me')->assertNoContent();
    $newPhone = installForDeleting();

    $signedIn = withViewerToken($newPhone['token'])
        ->postJson('/api/v1/auth/apple', ['identity_token' => appleId()->tokenFor('001234.abcdef')])
        ->assertOk()
        ->assertJsonPath('viewer.id', $newPhone['id']);

    withViewerToken($signedIn->json('token'))->getJson('/api/v1/my-list')->assertExactJson(['series' => []]);
});

it('takes the Viewer’s likes away and keeps their Ballots counted', function () {
    $vote = Vote::factory()->for($this->episode)->create();
    $leaving = installForDeleting();
    withViewerToken($leaving['token'])->putJson("/api/v1/episodes/{$this->episode->id}/like")->assertOk();
    withViewerToken($leaving['token'])->postJson("/api/v1/votes/{$vote->id}/ballots", ['option_id' => $vote->options[0]->id])->assertCreated();
    $staying = installForDeleting();
    withViewerToken($staying['token'])->postJson("/api/v1/votes/{$vote->id}/ballots", ['option_id' => $vote->options[1]->id])->assertCreated();

    withViewerToken($leaving['token'])->deleteJson('/api/v1/me')->assertNoContent();

    withViewerToken($staying['token'])->getJson("/api/v1/episodes/{$this->episode->id}/vote")->assertJsonPath('vote.total_ballots', 2);
    expect(withViewerToken($staying['token'])->getJson('/api/v1/feed')->json('items.0.like_count'))->toBe(0);
});

it('forgets the Viewer’s progress, My List and Continue watching', function () {
    // Nothing in the API can show a deleted Viewer's rows, so this one looks in the database.
    $phone = installForDeleting();
    withViewerToken($phone['token'])->putJson("/api/v1/episodes/{$this->episode->id}/progress", ['position_seconds' => 20, 'completed' => false])->assertNoContent();
    withViewerToken($phone['token'])->putJson("/api/v1/series/{$this->series->id}/save")->assertOk();
    withViewerToken($phone['token'])->deleteJson("/api/v1/continue-watching/{$this->series->id}")->assertNoContent();

    withViewerToken($phone['token'])->deleteJson('/api/v1/me')->assertNoContent();

    foreach (['watch_progress', 'saved_series', 'hidden_series', 'likes'] as $table) {
        $this->assertDatabaseMissing($table, ['viewer_id' => $phone['id']]);
    }
    $this->assertDatabaseMissing('viewers', ['id' => $phone['id'], 'deleted_at' => null]);
});

it('stops pushing to the deleted Viewer’s phone, and forgets their Reminders', function () {
    $comingSoon = Series::factory()->comingSoon()->create();
    $phone = installForDeleting();
    withViewerToken($phone['token'])->putJson('/api/v1/push-tokens', ['token' => 'ExponentPushToken[deleted-phone]', 'platform' => 'ios'])->assertNoContent();
    withViewerToken($phone['token'])->putJson("/api/v1/series/{$comingSoon->id}/reminder")->assertJsonPath('reminded', true);

    withViewerToken($phone['token'])->deleteJson('/api/v1/me')->assertNoContent();
    goLiveInTheCms($comingSoon);

    expect(expoPush()->sent())->toBe([]);
    $this->assertDatabaseMissing('reminders', ['viewer_id' => $phone['id']]);
});

it('requires a Viewer token', function () {
    withViewerToken(null)->deleteJson('/api/v1/me')->assertUnauthorized();
});
