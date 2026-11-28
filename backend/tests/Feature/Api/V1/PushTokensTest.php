<?php

declare(strict_types=1);

use App\Models\Series;

/*
 * Push tokens: PUT /push-tokens registers the device the app runs on, and
 * DELETE /push-tokens/{token} forgets it. A registered device gets its
 * Viewer's pushes, seen here through a Reminder whose Series goes Live.
 */

const PHONE_PUSH_TOKEN = 'ExponentPushToken[xxxxxxxxxxxxxxxxxxxxxx]';

beforeEach(function () {
    $this->series = Series::factory()->comingSoon()->create(['slug' => 'family-business']);
});

/** The signed-in Viewer sets a Reminder on the test's Series. */
function remindMe(): void
{
    test()->putJson('/api/v1/series/'.test()->series->id.'/reminder')->assertOk();
}

it('registers the device, which then gets the Viewer’s pushes', function () {
    actingAsViewer();
    remindMe();

    $this->putJson('/api/v1/push-tokens', ['token' => PHONE_PUSH_TOKEN, 'platform' => 'ios'])->assertNoContent();
    goLiveInTheCms($this->series);

    expect(pushedTokens())->toBe([PHONE_PUSH_TOKEN]);
});

it('keeps one device however often the app registers it', function () {
    actingAsViewer();
    remindMe();

    $this->putJson('/api/v1/push-tokens', ['token' => PHONE_PUSH_TOKEN, 'platform' => 'ios'])->assertNoContent();
    $this->putJson('/api/v1/push-tokens', ['token' => PHONE_PUSH_TOKEN, 'platform' => 'ios'])->assertNoContent();
    goLiveInTheCms($this->series);

    expect(pushedTokens())->toBe([PHONE_PUSH_TOKEN]);
});

it('gives a device to the Viewer who registered it last, so it stops getting the previous one’s pushes', function () {
    actingAsViewer();
    remindMe();
    $this->putJson('/api/v1/push-tokens', ['token' => PHONE_PUSH_TOKEN, 'platform' => 'ios'])->assertNoContent();

    // The app was reinstalled: a new Viewer on the same phone, without the Reminder.
    actingAsViewer();
    $this->putJson('/api/v1/push-tokens', ['token' => PHONE_PUSH_TOKEN, 'platform' => 'ios'])->assertNoContent();
    goLiveInTheCms($this->series);

    expect(expoPush()->sent())->toBe([]);
});

it('turns away a token that isn’t an Expo push token, or a platform the app doesn’t run on', function (array $body, string $field) {
    actingAsViewer();

    $this->putJson('/api/v1/push-tokens', $body)->assertUnprocessable()->assertOnlyJsonValidationErrors([$field]);
})->with([
    'no token' => [['platform' => 'ios'], 'token'],
    'a raw APNs device token' => [['token' => '740f4707bebcf74f9b7c25d48e3358945f6aa01da5ddb387462c7eaf61bb78ad', 'platform' => 'ios'], 'token'],
    'an empty Expo token' => [['token' => 'ExponentPushToken[]', 'platform' => 'ios'], 'token'],
    'no platform' => [['token' => PHONE_PUSH_TOKEN], 'platform'],
    'the web' => [['token' => PHONE_PUSH_TOKEN, 'platform' => 'web'], 'platform'],
]);

it('accepts both forms of Expo push token', function (string $token) {
    actingAsViewer();

    $this->putJson('/api/v1/push-tokens', ['token' => $token, 'platform' => 'android'])->assertNoContent();
})->with(['ExponentPushToken[xxxxxxxxxxxxxxxxxxxxxx]', 'ExpoPushToken[xxxxxxxxxxxxxxxxxxxxxx]']);

it('answers 401 without a Viewer', function () {
    $this->putJson('/api/v1/push-tokens', ['token' => PHONE_PUSH_TOKEN, 'platform' => 'ios'])->assertUnauthorized();
    $this->deleteJson('/api/v1/push-tokens/'.rawurlencode(PHONE_PUSH_TOKEN))->assertUnauthorized();
});

it('forgets a device the Viewer removes, and only their own', function () {
    $viewer = actingAsViewer();
    remindMe();
    $this->putJson('/api/v1/push-tokens', ['token' => PHONE_PUSH_TOKEN, 'platform' => 'ios'])->assertNoContent();
    $this->putJson('/api/v1/push-tokens', ['token' => 'ExponentPushToken[tablet]', 'platform' => 'ios'])->assertNoContent();

    actingAsViewer();
    $this->deleteJson('/api/v1/push-tokens/'.rawurlencode('ExponentPushToken[tablet]'))->assertNoContent();

    actingAsViewer($viewer);
    $this->deleteJson('/api/v1/push-tokens/'.rawurlencode(PHONE_PUSH_TOKEN))->assertNoContent();
    $this->deleteJson('/api/v1/push-tokens/'.rawurlencode(PHONE_PUSH_TOKEN))->assertNoContent();
    goLiveInTheCms($this->series);

    expect(pushedTokens())->toBe(['ExponentPushToken[tablet]']);
});
