<?php

declare(strict_types=1);

use App\Models\Episode;
use App\Models\Series;
use App\Models\Vote;
use Illuminate\Testing\TestResponse;

/*
 * POST /auth/apple: Sign in with Apple links the anonymous Viewer to an Apple
 * identity, so Plus, My List and progress follow the person to a new phone.
 * If the identity is already linked to another Viewer, that Viewer wins and
 * the anonymous one merges into it.
 */

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00:00');
});

/**
 * Registers a new install, as the app does on first launch.
 *
 * @return array{id: string, token: string}
 */
function newInstall(): array
{
    $registration = withViewerToken(null)
        ->postJson('/api/v1/viewers', ['install_id' => fake()->uuid(), 'platform' => 'ios'])
        ->assertCreated();

    return ['id' => $registration->json('viewer.id'), 'token' => $registration->json('token')];
}

/**
 * Signs the install holding this token in with Apple as `$sub`.
 */
function signInWithApple(string $token, string $sub, ?string $email = null): TestResponse
{
    return withViewerToken($token)->postJson('/api/v1/auth/apple', [
        'identity_token' => appleId()->tokenFor($sub, $email),
    ]);
}

it('links a new Apple identity to the Viewer who signs in', function () {
    $phone = newInstall();

    $signedIn = signInWithApple($phone['token'], '001234.abcdef', 'fan@privaterelay.appleid.com')
        ->assertOk()
        ->assertJsonPath('viewer.id', $phone['id'])
        ->assertJsonPath('viewer.signed_in', true);

    withViewerToken($signedIn->json('token'))->getJson('/api/v1/me')
        ->assertJsonPath('viewer.id', $phone['id'])
        ->assertJsonPath('viewer.signed_in', true);
});

it('refuses a token Apple didn’t issue for the app, without signing the Viewer in', function () {
    $phone = newInstall();

    withViewerToken($phone['token'])->postJson('/api/v1/auth/apple', ['identity_token' => 'not-from-apple'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('identity_token');

    withViewerToken($phone['token'])->getJson('/api/v1/me')->assertJsonPath('viewer.signed_in', false);
});

it('says so when Apple can’t be reached', function () {
    $phone = newInstall();
    $token = appleId()->tokenFor('001234.abcdef');
    appleId()->goDown();

    withViewerToken($phone['token'])->postJson('/api/v1/auth/apple', ['identity_token' => $token])
        ->assertServiceUnavailable()
        ->assertJsonPath('message', 'Couldn’t reach Apple. Try again.');
});

it('requires an identity token and a Viewer token', function () {
    $phone = newInstall();
    withViewerToken($phone['token'])->postJson('/api/v1/auth/apple', [])->assertJsonValidationErrors('identity_token');

    withViewerToken(null)->postJson('/api/v1/auth/apple', ['identity_token' => appleId()->tokenFor('001234.abcdef')])
        ->assertUnauthorized();
});

it('merges a new phone’s anonymous Viewer into the Viewer the Apple identity is linked to', function () {
    $firstPhone = newInstall();
    signInWithApple($firstPhone['token'], '001234.abcdef')->assertOk();
    $newPhone = newInstall();

    $signedIn = signInWithApple($newPhone['token'], '001234.abcdef')
        ->assertOk()
        ->assertJsonPath('viewer.id', $firstPhone['id'])
        ->assertJsonPath('viewer.signed_in', true);

    withViewerToken($signedIn->json('token'))->getJson('/api/v1/me')->assertJsonPath('viewer.id', $firstPhone['id']);
    // The anonymous Viewer is gone, and so is its token.
    withViewerToken($newPhone['token'])->getJson('/api/v1/me')->assertUnauthorized();
    // The first phone stays signed in.
    withViewerToken($firstPhone['token'])->getJson('/api/v1/me')->assertJsonPath('viewer.id', $firstPhone['id']);
});

it('lets the new phone’s install register again after the merge, as a new anonymous Viewer', function () {
    $firstPhone = newInstall();
    signInWithApple($firstPhone['token'], '001234.abcdef')->assertOk();
    $installId = fake()->uuid();
    $newPhone = withViewerToken(null)->postJson('/api/v1/viewers', ['install_id' => $installId, 'platform' => 'ios'])->json();
    signInWithApple($newPhone['token'], '001234.abcdef')->assertOk();

    $again = withViewerToken(null)->postJson('/api/v1/viewers', ['install_id' => $installId, 'platform' => 'ios'])
        ->assertCreated()
        ->assertJsonPath('viewer.signed_in', false);

    expect($again->json('viewer.id'))->not->toBeIn([$firstPhone['id'], $newPhone['viewer']['id']]);
});

it('signs in again as the same Apple identity without changing anything', function () {
    $phone = newInstall();
    signInWithApple($phone['token'], '001234.abcdef')->assertOk();

    $again = signInWithApple($phone['token'], '001234.abcdef')->assertOk()->assertJsonPath('viewer.id', $phone['id']);

    withViewerToken($again->json('token'))->getJson('/api/v1/me')->assertJsonPath('viewer.id', $phone['id']);
    withViewerToken($phone['token'])->getJson('/api/v1/me')->assertJsonPath('viewer.id', $phone['id']);
});

it('refuses another Apple identity while the Viewer is signed in', function (bool $linkedElsewhere) {
    $phone = newInstall();
    signInWithApple($phone['token'], '001234.abcdef')->assertOk();
    if ($linkedElsewhere) {
        signInWithApple(newInstall()['token'], '009999.zzzzzz')->assertOk();
    }

    signInWithApple($phone['token'], '009999.zzzzzz')
        ->assertConflict()
        ->assertJsonPath('message', 'You’re signed in with another Apple ID. Sign out first.');

    withViewerToken($phone['token'])->getJson('/api/v1/me')->assertJsonPath('viewer.id', $phone['id']);
})->with([
    'a new identity' => false,
    'one linked to another Viewer' => true,
]);

it('signs one phone out, leaving the account signed in on others', function () {
    $firstPhone = newInstall();
    signInWithApple($firstPhone['token'], '001234.abcdef')->assertOk();
    $secondPhone = signInWithApple(newInstall()['token'], '001234.abcdef')->json('token');

    withViewerToken($secondPhone)->postJson('/api/v1/auth/sign-out')->assertNoContent();

    withViewerToken($secondPhone)->getJson('/api/v1/me')->assertUnauthorized();
    withViewerToken($firstPhone['token'])->getJson('/api/v1/me')->assertJsonPath('viewer.signed_in', true);
});

it('keeps My List from both phones when the Viewers merge', function () {
    [$saved, $savedOnBoth, $savedOnNew] = Series::factory()->live()->count(3)
        ->sequence(['slug' => 'miss-malfoid'], ['slug' => 'salt-and-iron'], ['slug' => 'the-other-boy'])
        ->create();
    $firstPhone = newInstall();
    signInWithApple($firstPhone['token'], '001234.abcdef')->assertOk();
    withViewerToken($firstPhone['token'])->putJson("/api/v1/series/{$saved->id}/save")->assertOk();
    $this->travel(1)->minute();
    withViewerToken($firstPhone['token'])->putJson("/api/v1/series/{$savedOnBoth->id}/save")->assertOk();
    $newPhone = newInstall();
    $this->travel(1)->minute();
    withViewerToken($newPhone['token'])->putJson("/api/v1/series/{$savedOnBoth->id}/save")->assertOk();
    $this->travel(1)->minute();
    withViewerToken($newPhone['token'])->putJson("/api/v1/series/{$savedOnNew->id}/save")->assertOk();

    $token = signInWithApple($newPhone['token'], '001234.abcdef')->assertOk()->json('token');

    // Once each, most recently saved first.
    expect(array_column(withViewerToken($token)->getJson('/api/v1/my-list')->assertOk()->json('series'), 'slug'))
        ->toBe(['the-other-boy', 'salt-and-iron', 'miss-malfoid']);
});

/**
 * A Live Series with watchable Episodes 1..$count.
 */
function seriesForMerging(int $count): Series
{
    $series = Series::factory()->live()->create(['slug' => fake()->unique()->slug(2)]);
    Episode::factory()->for($series)->watchable()->count($count)
        ->sequence(fn ($sequence) => ['number' => $sequence->index + 1])
        ->create();

    return $series;
}

/**
 * Reports progress from the phone holding this token, a minute after the last report.
 */
function progressOnPhone(string $token, Episode $episode, int $positionSeconds): void
{
    test()->travel(1)->minute();
    withViewerToken($token)->putJson("/api/v1/episodes/{$episode->id}/progress", [
        'position_seconds' => $positionSeconds,
        'completed' => false,
    ])->assertNoContent();
}

it('keeps the later progress in each Episode when the Viewers merge', function () {
    $series = seriesForMerging(3);
    [$first, $second, $third] = $series->episodes()->orderBy('number')->get();
    $firstPhone = newInstall();
    signInWithApple($firstPhone['token'], '001234.abcdef')->assertOk();
    $newPhone = newInstall();
    progressOnPhone($firstPhone['token'], $first, 50);
    progressOnPhone($newPhone['token'], $second, 7);
    progressOnPhone($newPhone['token'], $first, 12);
    progressOnPhone($firstPhone['token'], $second, 33);
    progressOnPhone($newPhone['token'], $third, 5);

    $token = signInWithApple($newPhone['token'], '001234.abcdef')->assertOk()->json('token');

    expect(array_column(withViewerToken($token)->getJson("/api/v1/series/{$series->slug}")->json('episodes'), 'progress_seconds'))
        ->toBe([12, 33, 5]);
});

it('keeps the linked Viewer’s Ballot where both phones voted', function () {
    $series = seriesForMerging(2);
    [$votedOnBoth, $votedOnNew] = $series->episodes()->orderBy('number')->get()
        ->map(fn (Episode $episode) => Vote::factory()->for($episode)->create());
    $firstPhone = newInstall();
    signInWithApple($firstPhone['token'], '001234.abcdef')->assertOk();
    $newPhone = newInstall();
    withViewerToken($firstPhone['token'])->postJson("/api/v1/votes/{$votedOnBoth->id}/ballots", ['option_id' => $votedOnBoth->options[0]->id])->assertCreated();
    withViewerToken($newPhone['token'])->postJson("/api/v1/votes/{$votedOnBoth->id}/ballots", ['option_id' => $votedOnBoth->options[1]->id])->assertCreated();
    withViewerToken($newPhone['token'])->postJson("/api/v1/votes/{$votedOnNew->id}/ballots", ['option_id' => $votedOnNew->options[1]->id])->assertCreated();

    $token = signInWithApple($newPhone['token'], '001234.abcdef')->assertOk()->json('token');

    // One person, one Ballot per Vote.
    withViewerToken($token)->getJson("/api/v1/episodes/{$votedOnBoth->episode_id}/vote")
        ->assertJsonPath('vote.my_option_id', $votedOnBoth->options[0]->id)
        ->assertJsonPath('vote.total_ballots', 1);
    withViewerToken($token)->getJson("/api/v1/episodes/{$votedOnNew->episode_id}/vote")
        ->assertJsonPath('vote.my_option_id', $votedOnNew->options[1]->id)
        ->assertJsonPath('vote.total_ballots', 1);
});

it('keeps likes from both phones, counting each Episode once', function () {
    $series = seriesForMerging(2);
    [$likedOnBoth, $likedOnNew] = $series->episodes()->orderBy('number')->get();
    $firstPhone = newInstall();
    signInWithApple($firstPhone['token'], '001234.abcdef')->assertOk();
    $newPhone = newInstall();
    withViewerToken($firstPhone['token'])->putJson("/api/v1/episodes/{$likedOnBoth->id}/like")->assertOk();
    withViewerToken($newPhone['token'])->putJson("/api/v1/episodes/{$likedOnBoth->id}/like")->assertJsonPath('like_count', 2);
    withViewerToken($newPhone['token'])->putJson("/api/v1/episodes/{$likedOnNew->id}/like")->assertOk();

    $token = signInWithApple($newPhone['token'], '001234.abcdef')->assertOk()->json('token');

    $items = withViewerToken($token)->getJson("/api/v1/feed?from_episode={$likedOnBoth->id}")->json('items');
    expect(array_map(fn (array $item) => [$item['liked'], $item['like_count']], $items))->toBe([[true, 1], [true, 1]]);
});

it('keeps a Series out of Continue watching if the later removal says so', function () {
    $series = seriesForMerging(2);
    [$first, $second] = $series->episodes()->orderBy('number')->get();
    $firstPhone = newInstall();
    signInWithApple($firstPhone['token'], '001234.abcdef')->assertOk();
    $newPhone = newInstall();
    progressOnPhone($firstPhone['token'], $first, 20);
    withViewerToken($firstPhone['token'])->deleteJson("/api/v1/continue-watching/{$series->id}")->assertNoContent();
    progressOnPhone($newPhone['token'], $second, 10);
    $this->travel(1)->minute();
    withViewerToken($newPhone['token'])->deleteJson("/api/v1/continue-watching/{$series->id}")->assertNoContent();

    $token = signInWithApple($newPhone['token'], '001234.abcdef')->assertOk()->json('token');

    withViewerToken($token)->getJson('/api/v1/continue-watching')->assertExactJson(['items' => []]);
});

it('keeps Reminders and devices from both phones, so each device gets one push per Series', function () {
    [$remindedOnBoth, $remindedOnNew] = Series::factory()->comingSoon()->count(2)->create();
    $firstPhone = newInstall();
    signInWithApple($firstPhone['token'], '001234.abcdef')->assertOk();
    $newPhone = newInstall();
    foreach ([[$firstPhone, 'ExponentPushToken[first-phone]', [$remindedOnBoth]], [$newPhone, 'ExponentPushToken[new-phone]', [$remindedOnBoth, $remindedOnNew]]] as [$phone, $device, $reminders]) {
        withViewerToken($phone['token'])->putJson('/api/v1/push-tokens', ['token' => $device, 'platform' => 'ios'])->assertNoContent();
        foreach ($reminders as $series) {
            withViewerToken($phone['token'])->putJson("/api/v1/series/{$series->id}/reminder")->assertJsonPath('reminded', true);
        }
    }

    $token = signInWithApple($newPhone['token'], '001234.abcdef')->assertOk()->json('token');

    expect(array_column(withViewerToken($token)->getJson('/api/v1/discover')->json('sections.*.series.*'), 'reminded'))->toBe([true, true]);
    goLiveInTheCms($remindedOnBoth);
    expect(pushedTokens())->toBe(['ExponentPushToken[first-phone]', 'ExponentPushToken[new-phone]']);
    goLiveInTheCms($remindedOnNew);
    expect(pushedTokens())->toBe(['ExponentPushToken[first-phone]', 'ExponentPushToken[first-phone]', 'ExponentPushToken[new-phone]', 'ExponentPushToken[new-phone]']);
});

it('brings the linked Viewer’s Plus to the new phone', function () {
    $locked = seriesForMerging(8)->episodes()->where('number', 8)->firstOrFail();
    $firstPhone = newInstall();
    signInWithApple($firstPhone['token'], '001234.abcdef')->assertOk();
    revenueCat()->givePlus($firstPhone['id'], expiresAt: now()->addWeek());
    withViewerToken($firstPhone['token'])->postJson('/api/v1/me/plus/refresh')->assertJsonPath('viewer.has_plus', true);
    $newPhone = newInstall();
    // A Plus that ended yesterday, from an earlier subscription on the new phone, changes nothing.
    revenueCat()->givePlus($newPhone['id'], expiresAt: now()->subDay(), willRenew: false);

    $token = signInWithApple($newPhone['token'], '001234.abcdef')
        ->assertJsonPath('viewer.has_plus', true)
        ->assertJsonPath('viewer.plus_expires_at', '2026-12-08T12:00:00.000000Z')
        ->json('token');

    withViewerToken($token)->postJson("/api/v1/episodes/{$locked->id}/playback")->assertOk();
});

it('keeps Plus bought on the new phone before signing in', function () {
    $firstPhone = newInstall();
    signInWithApple($firstPhone['token'], '001234.abcdef')->assertOk();
    $newPhone = newInstall();
    // RevenueCat knows the purchase by the new phone's Viewer id.
    revenueCat()->givePlus($newPhone['id'], expiresAt: now()->addWeek());
    withViewerToken($newPhone['token'])->postJson('/api/v1/me/plus/refresh')->assertJsonPath('viewer.has_plus', true);

    $token = signInWithApple($newPhone['token'], '001234.abcdef')
        ->assertJsonPath('viewer.id', $firstPhone['id'])
        ->assertJsonPath('viewer.has_plus', true)
        ->assertJsonPath('viewer.plus_expires_at', '2026-12-08T12:00:00.000000Z')
        ->json('token');

    // A later refresh still finds it under the merged Viewer's id, until a restore moves it.
    withViewerToken($token)->postJson('/api/v1/me/plus/refresh')->assertJsonPath('viewer.has_plus', true);
    withViewerToken($firstPhone['token'])->getJson('/api/v1/me')->assertJsonPath('viewer.has_plus', true);
});

it('keeps the longer-lasting Plus when RevenueCat can’t be reached during sign-in', function () {
    $firstPhone = newInstall();
    signInWithApple($firstPhone['token'], '001234.abcdef')->assertOk();
    revenueCat()->givePlus($firstPhone['id'], expiresAt: now()->addDays(2), willRenew: false);
    withViewerToken($firstPhone['token'])->postJson('/api/v1/me/plus/refresh')->assertOk();
    $newPhone = newInstall();
    revenueCat()->givePlus($newPhone['id'], expiresAt: now()->addWeek());
    withViewerToken($newPhone['token'])->postJson('/api/v1/me/plus/refresh')->assertOk();
    revenueCat()->goDown();

    signInWithApple($newPhone['token'], '001234.abcdef')->assertOk()->assertJson(['viewer' => [
        'id' => $firstPhone['id'],
        'has_plus' => true,
        'plus_expires_at' => '2026-12-08T12:00:00.000000Z',
        'plus_will_renew' => true,
    ]]);
});
