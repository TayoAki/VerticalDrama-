<?php

declare(strict_types=1);

use App\Integrations\Expo\HttpExpoPush;
use App\Integrations\Expo\PushMessage;
use App\Integrations\Expo\PushReceipt;
use App\Integrations\Expo\PushTicket;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

/*
 * The real Expo push adapter against Expo's push API, with fixture responses
 * taken from the examples and response schemas in Expo's docs
 * (tests/Fixtures/Expo,
 * https://docs.expo.dev/push-notifications/sending-notifications/).
 * Everything else uses FakeExpoPush.
 */

beforeEach(fn () => Sleep::fake());

function expoFixture(string $name): array
{
    return json_decode(file_get_contents(base_path("tests/Fixtures/Expo/{$name}.json")), true, flags: JSON_THROW_ON_ERROR);
}

function aPush(string $token): PushMessage
{
    return new PushMessage($token, 'Family Business is Live', 'Episode 1 is ready. Tap to start watching.', ['series_slug' => 'family-business']);
}

/**
 * Answers each send with one ok ticket per message, numbered from 1 across requests.
 */
function expoAcceptsEverything(): void
{
    $issued = 0;
    Http::fake(['exp.host/--/api/v2/push/send' => function (Request $request) use (&$issued) {
        return Http::response(['data' => array_map(function () use (&$issued) {
            return ['status' => 'ok', 'id' => 'receipt-'.++$issued];
        }, $request->data())]);
    }]);
}

it('posts the messages as a JSON array, with Expo’s headers and no access token unless one is set', function () {
    Http::fake(['exp.host/*' => Http::response(expoFixture('send-tickets'))]);

    (new HttpExpoPush)->send([aPush('ExponentPushToken[xxxxxxxxxxxxxxxxxxxxxx]'), aPush('ExponentPushToken[yyyyyyyyyyyyyyyyyyyyyy]')]);

    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && $request->url() === 'https://exp.host/--/api/v2/push/send'
        && $request->header('Accept') === ['application/json']
        && $request->header('Accept-Encoding') === ['gzip, deflate']
        && $request->header('Content-Type') === ['application/json']
        && ! $request->hasHeader('Authorization')
        && $request->body() === json_encode([
            ['to' => 'ExponentPushToken[xxxxxxxxxxxxxxxxxxxxxx]', 'title' => 'Family Business is Live', 'body' => 'Episode 1 is ready. Tap to start watching.', 'data' => ['series_slug' => 'family-business'], 'sound' => 'default'],
            ['to' => 'ExponentPushToken[yyyyyyyyyyyyyyyyyyyyyy]', 'title' => 'Family Business is Live', 'body' => 'Episode 1 is ready. Tap to start watching.', 'data' => ['series_slug' => 'family-business'], 'sound' => 'default'],
        ]));
});

it('sends the access token for enhanced push security when one is set', function () {
    Http::fake(['exp.host/*' => Http::response(expoFixture('send-tickets'))]);

    (new HttpExpoPush(accessToken: 'expo-access-token'))->send([aPush('ExponentPushToken[a]'), aPush('ExponentPushToken[b]')]);

    Http::assertSent(fn (Request $request) => $request->header('Authorization') === ['Bearer expo-access-token']);
});

it('reads the tickets in the order the messages were sent, refusals included', function () {
    Http::fake(['exp.host/*' => Http::response(expoFixture('send-tickets'))]);

    $tickets = (new HttpExpoPush)->send([aPush('ExponentPushToken[xxxxxxxxxxxxxxxxxxxxxx]'), aPush('ExponentPushToken[yyyyyyyyyyyyyyyyyyyyyy]')]);

    expect($tickets)->toEqual([
        new PushTicket(null, 'DeviceNotRegistered'),
        new PushTicket('XXXXXXXX-XXXX-XXXX-XXXX-XXXXXXXXXXXX'),
    ])->and($tickets[0]->deviceNotRegistered())->toBeTrue();
});

it('sends at most 100 messages per request, and keeps every ticket in order', function () {
    expoAcceptsEverything();
    $messages = array_map(fn (int $n) => aPush("ExponentPushToken[device-{$n}]"), range(1, 250));

    $tickets = (new HttpExpoPush)->send($messages);

    $batches = Http::recorded()->map(fn (array $pair) => count($pair[0]->data()))->all();
    expect($batches)->toBe([100, 100, 50])
        ->and(array_map(fn (PushTicket $ticket) => $ticket->receiptId, $tickets))
        ->toBe(array_map(fn (int $n) => "receipt-{$n}", range(1, 250)));
});

it('reads receipts, leaving out the ones that aren’t ready', function () {
    Http::fake(['exp.host/*' => Http::response(expoFixture('receipts'))]);

    $receipts = (new HttpExpoPush)->receipts([
        'XXXXXXXX-XXXX-XXXX-XXXX-XXXXXXXXXXXX',
        'YYYYYYYY-YYYY-YYYY-YYYY-YYYYYYYYYYYY',
        'ZZZZZZZZ-ZZZZ-ZZZZ-ZZZZ-ZZZZZZZZZZZZ',
    ]);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://exp.host/--/api/v2/push/getReceipts'
        && $request->data() === ['ids' => ['XXXXXXXX-XXXX-XXXX-XXXX-XXXXXXXXXXXX', 'YYYYYYYY-YYYY-YYYY-YYYY-YYYYYYYYYYYY', 'ZZZZZZZZ-ZZZZ-ZZZZ-ZZZZ-ZZZZZZZZZZZZ']]);
    expect($receipts)->toEqual([
        'XXXXXXXX-XXXX-XXXX-XXXX-XXXXXXXXXXXX' => new PushReceipt,
        'ZZZZZZZZ-ZZZZ-ZZZZ-ZZZZ-ZZZZZZZZZZZZ' => new PushReceipt('DeviceNotRegistered'),
    ]);
});

it('asks for at most 1000 receipts per request', function () {
    Http::fake(['exp.host/*' => Http::response(['data' => []])]);

    (new HttpExpoPush)->receipts(array_map(fn (int $n) => "receipt-{$n}", range(1, 1500)));

    expect(Http::recorded()->map(fn (array $pair) => count($pair[0]->data()['ids']))->all())->toBe([1000, 500]);
});

it('backs off and tries again when Expo is busy or down', function (int $status) {
    Http::fakeSequence('exp.host/*')
        ->push(['errors' => [['code' => 'TOO_MANY_REQUESTS', 'message' => 'Slow down.']]], $status)
        ->push(expoFixture('send-tickets'));

    $tickets = (new HttpExpoPush)->send([aPush('ExponentPushToken[a]'), aPush('ExponentPushToken[b]')]);

    expect($tickets[1]->receiptId)->toBe('XXXXXXXX-XXXX-XXXX-XXXX-XXXXXXXXXXXX');
    Http::assertSentCount(2);
    Sleep::assertSlept(fn ($duration) => $duration->totalMilliseconds === 1000.0, times: 1);
})->with(['rate limited' => 429, 'down' => 503]);

it('gives up at once on a request Expo will never accept', function () {
    Http::fake(['exp.host/*' => Http::response(['errors' => [['code' => 'PUSH_TOO_MANY_EXPERIENCE_IDS', 'message' => 'Mixed projects.']]], 400)]);

    expect(fn () => (new HttpExpoPush)->send([aPush('ExponentPushToken[a]')]))->toThrow(RequestException::class);
    Http::assertSentCount(1);
});
