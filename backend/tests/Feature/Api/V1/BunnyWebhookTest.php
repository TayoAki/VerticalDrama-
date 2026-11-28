<?php

declare(strict_types=1);

use App\Domain\Catalogue\CutKind;
use App\Domain\Catalogue\CutStatus;
use App\Models\Cut;
use App\Models\Episode;
use App\Models\Series;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/*
 * Bunny reports encoding progress to POST /api/v1/webhooks/bunny. A Cut turns
 * ready or failed, and the Series page shows what that means for Episode access.
 */

const VIDEO_GUID = 'a1b2c3d4-0000-4000-8000-123456789abc';
const READONLY_KEY = 'test-readonly-api-key';

/**
 * POSTs a raw body the way Bunny does, signed with the library's Read-Only API key.
 *
 * @param  array<string, string>  $headers  overrides for the signature headers
 */
function deliverBunnyWebhook(string $body, array $headers = []): TestResponse
{
    $headers = [
        'X-BunnyStream-Signature-Version' => 'v1',
        'X-BunnyStream-Signature-Algorithm' => 'hmac-sha256',
        'X-BunnyStream-Signature' => hash_hmac('sha256', $body, READONLY_KEY),
        ...$headers,
    ];
    $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
    foreach (array_filter($headers) as $name => $value) {
        $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
    }

    return test()->call('POST', '/api/v1/webhooks/bunny', server: $server, content: $body);
}

/**
 * A video webhook body for VIDEO_GUID.
 */
function bunnyEvent(int $status, string $timestamp, ?string $eventId = null): string
{
    return json_encode([
        'VideoLibraryId' => 12345,
        'VideoGuid' => VIDEO_GUID,
        'Status' => $status,
        'EventId' => $eventId ?? (string) Str::uuid(),
        'Timestamp' => $timestamp,
        'IsLiveStreamWebhook' => false,
    ], JSON_THROW_ON_ERROR);
}

/**
 * A Live Series whose episode 1 has one Anime Cut, VIDEO_GUID, in the given status.
 */
function episodeWithCut(CutStatus $status): void
{
    $series = Series::factory()->live()->create(['slug' => 'miss-malfoid']);
    $episode = Episode::factory()->for($series)->create(['number' => 1]);
    Cut::factory()->for($episode)->create([
        'kind' => CutKind::Anime,
        'bunny_video_id' => VIDEO_GUID,
        'status' => $status,
        'status_changed_at' => now(),
    ]);
}

function episodeOneAccess(): string
{
    return test()->getJson('/api/v1/series/miss-malfoid')->json('episodes.0.access');
}

beforeEach(function () {
    config(['services.bunny_stream.readonly_api_key' => READONLY_KEY]);
    $this->travelTo('2026-12-01 12:00:00');
    actingAsViewer();
});

it('makes the Episode watchable when Bunny finishes encoding its Cut', function () {
    episodeWithCut(CutStatus::Processing);
    expect(episodeOneAccess())->toBe('unavailable');

    deliverBunnyWebhook(file_get_contents(base_path('tests/Fixtures/Bunny/webhook-finished.json')))
        ->assertNoContent();

    expect(episodeOneAccess())->toBe('granted');
});

it('treats the first finished resolution as ready', function () {
    episodeWithCut(CutStatus::Processing);

    deliverBunnyWebhook(bunnyEvent(4, '2026-12-01T12:03:00.0000000Z'))->assertNoContent();

    expect(episodeOneAccess())->toBe('granted');
});

it('makes the Episode unavailable when encoding fails', function () {
    episodeWithCut(CutStatus::Ready);

    deliverBunnyWebhook(bunnyEvent(5, '2026-12-01T12:03:00.0000000Z'))->assertNoContent();

    expect(episodeOneAccess())->toBe('unavailable');
});

it('ignores progress events that do not change whether a Cut can play', function (int $status) {
    episodeWithCut(CutStatus::Ready);

    deliverBunnyWebhook(bunnyEvent($status, '2026-12-01T12:03:00.0000000Z'))->assertNoContent();

    expect(episodeOneAccess())->toBe('granted');
})->with([
    'queued' => 0,
    'processing' => 1,
    'encoding' => 2,
    'captions generated' => 9,
]);

it('ignores an event older than the Cut’s last change', function () {
    episodeWithCut(CutStatus::Processing);
    deliverBunnyWebhook(bunnyEvent(5, '2026-12-01T12:10:00.0000000Z'))->assertNoContent();

    // Delivered late by a retry, but it happened before the failure.
    deliverBunnyWebhook(bunnyEvent(3, '2026-12-01T12:05:00.0000000Z'))->assertNoContent();

    expect(episodeOneAccess())->toBe('unavailable');
});

it('applies each event once, however often Bunny delivers it', function () {
    episodeWithCut(CutStatus::Processing);
    $failed = bunnyEvent(5, '2026-12-01T12:05:00.0000000Z', eventId: 'event-failed');
    deliverBunnyWebhook($failed)->assertNoContent();
    deliverBunnyWebhook(bunnyEvent(3, '2026-12-01T12:05:00.0000000Z', eventId: 'event-finished'))->assertNoContent();
    expect(episodeOneAccess())->toBe('granted');

    deliverBunnyWebhook($failed)->assertNoContent();

    expect(episodeOneAccess())->toBe('granted');
});

it('ignores videos that no Cut uses', function () {
    deliverBunnyWebhook(bunnyEvent(3, '2026-12-01T12:05:00.0000000Z'))->assertNoContent();
});

it('refuses a webhook that Bunny did not sign', function (array $headers) {
    episodeWithCut(CutStatus::Processing);
    $body = bunnyEvent(3, '2026-12-01T12:05:00.0000000Z');

    deliverBunnyWebhook($body, $headers)->assertUnauthorized();

    expect(episodeOneAccess())->toBe('unavailable');
})->with([
    'wrong signature' => [['X-BunnyStream-Signature' => hash_hmac('sha256', 'another body', READONLY_KEY)]],
    'signed with another key' => [['X-BunnyStream-Signature' => hash_hmac('sha256', bunnyEvent(3, '2026-12-01T12:05:00.0000000Z'), 'another-key')]],
    'no signature' => [['X-BunnyStream-Signature' => '']],
    'unknown signature version' => [['X-BunnyStream-Signature-Version' => 'v2']],
    'unknown algorithm' => [['X-BunnyStream-Signature-Algorithm' => 'hmac-sha1']],
]);

it('refuses every webhook while no Read-Only API key is configured', function () {
    config(['services.bunny_stream.readonly_api_key' => null]);
    $body = bunnyEvent(3, '2026-12-01T12:05:00.0000000Z');

    deliverBunnyWebhook($body, ['X-BunnyStream-Signature' => hash_hmac('sha256', $body, '')])->assertUnauthorized();
});
