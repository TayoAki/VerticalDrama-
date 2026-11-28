<?php

declare(strict_types=1);

use App\Domain\Catalogue\CutStatus;
use App\Integrations\Bunny\HttpBunnyStream;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/*
 * The real Bunny Stream adapter, against fixture responses shaped like Bunny's
 * API reference (tests/Fixtures/Bunny). Everything else uses FakeBunnyStream.
 */

const GUID = 'a1b2c3d4-0000-4000-8000-123456789abc';

function httpBunny(): HttpBunnyStream
{
    return new HttpBunnyStream(
        libraryId: '12345',
        apiKey: 'test-api-key',
        cdnHost: 'vz-12345678-abc.b-cdn.net',
        tokenKey: 'test-token-key',
    );
}

function bunnyFixture(string $name): array
{
    return json_decode(file_get_contents(base_path("tests/Fixtures/Bunny/{$name}.json")), true, flags: JSON_THROW_ON_ERROR);
}

it('signs a playlist URL with a directory token for the whole video, as Bunny’s reference code does', function () {
    // Expected value produced by BunnyWay/BunnyCDN.TokenAuthentication@844578a (php/url_signing.php
    // and python3/token.py agree): sign_bcdn_url("https://vz-12345678-abc.b-cdn.net/{guid}/playlist.m3u8",
    // "test-token-key", 0, '', true, "/{guid}/", '', '', false, 1796140800).
    $url = httpBunny()->signedPlaylistUrl(GUID, CarbonImmutable::createFromTimestampUTC(1796140800));

    expect($url)->toBe(
        'https://vz-12345678-abc.b-cdn.net/bcdn_token=HS256-dObQ6cpk7mqU2KFbJB9Z4NYck5Gbdzx8U3odGDrbiJU'
        .'&token_path=%2Fa1b2c3d4-0000-4000-8000-123456789abc%2F&expires=1796140800'
        .'/a1b2c3d4-0000-4000-8000-123456789abc/playlist.m3u8'
    );
});

it('signs the thumbnail with a token for that one file, which opens nothing else of the video', function () {
    // Expected value from Bunny's reference sign_bcdn_url() at BunnyWay/BunnyCDN.TokenAuthentication@844578a
    // (php/url_signing.php) for a single file: is_directory = false and no path_allowed, so the token
    // goes in the query and the signature covers only the URL path and the expiry:
    // HMAC-SHA256("/{guid}/thumbnail.jpg" . "1796140800"), with no token_path.
    $url = httpBunny()->thumbnailUrl(GUID, CarbonImmutable::createFromTimestampUTC(1796140800));

    expect($url)->toBe(
        'https://vz-12345678-abc.b-cdn.net/a1b2c3d4-0000-4000-8000-123456789abc/thumbnail.jpg'
        .'?token=HS256--LB-1v2Xz8dzlYX34sgHEYEFplw-ZaGRiv3vngO5S9k&expires=1796140800'
    );
    // Bunny checks a token against the path it's used on (or the token_path it names), so it
    // can't open the playlist: the reference code signs that path, as a file or as the video's
    // directory, to other tokens.
    expect($url)->not->toContain('token_path')
        ->not->toContain('HS256-F1eKWNGqTzrnkvdZMQLmnB6O9MZT6xcwDIoDUh2hPDI') // /{guid}/playlist.m3u8 as a file
        ->not->toContain('HS256-dObQ6cpk7mqU2KFbJB9Z4NYck5Gbdzx8U3odGDrbiJU'); // the /{guid}/ directory
});

it('creates a video in the library and returns its GUID', function () {
    Http::fake(['video.bunnycdn.com/*' => Http::response(bunnyFixture('video-created'))]);

    expect(httpBunny()->createVideo('Miss Malfoid EP 1 (Anime)'))->toBe(GUID);

    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && $request->url() === 'https://video.bunnycdn.com/library/12345/videos'
        && $request->header('AccessKey') === ['test-api-key']
        && $request->data() === ['title' => 'Miss Malfoid EP 1 (Anime)']);
});

it('uploads the video file as the raw request body', function () {
    Http::fake(['video.bunnycdn.com/*' => Http::response(bunnyFixture('upload-ok'))]);
    $file = fopen('php://memory', 'r+');
    fwrite($file, 'fake mp4 bytes');
    rewind($file);

    httpBunny()->upload(GUID, $file);

    Http::assertSent(fn (Request $request) => $request->method() === 'PUT'
        && $request->url() === 'https://video.bunnycdn.com/library/12345/videos/'.GUID
        && $request->header('AccessKey') === ['test-api-key']
        && $request->body() === 'fake mp4 bytes');
});

it('fails loudly when Bunny refuses an upload', function () {
    Http::fake(['video.bunnycdn.com/*' => Http::response(['success' => false, 'message' => 'Unauthorized', 'statusCode' => 401], 401)]);
    $file = fopen('php://memory', 'r+');

    httpBunny()->upload(GUID, $file);
})->throws(RequestException::class);

it('reads a finished video as a ready Cut', function () {
    Http::fake(['video.bunnycdn.com/library/12345/videos/'.GUID => Http::response(bunnyFixture('video-finished'))]);

    expect(httpBunny()->videoStatus(GUID))->toBe(CutStatus::Ready);

    Http::assertSent(fn (Request $request) => $request->method() === 'GET'
        && $request->header('AccessKey') === ['test-api-key']);
});

it('maps the Get Video API’s own status numbers onto Cut statuses', function (array $video, CutStatus $expected) {
    Http::fake(['video.bunnycdn.com/*' => Http::response([...bunnyFixture('video-finished'), ...$video])]);

    expect(httpBunny()->videoStatus(GUID))->toBe($expected);
})->with([
    'created' => [['status' => 0, 'availableResolutions' => null], CutStatus::Processing],
    'transcoding, nothing playable yet' => [['status' => 3, 'availableResolutions' => null], CutStatus::Processing],
    'transcoding, one resolution playable' => [['status' => 3, 'availableResolutions' => '360p'], CutStatus::Ready],
    'error' => [['status' => 5], CutStatus::Failed],
    'upload failed' => [['status' => 6], CutStatus::Failed],
]);

it('reports no status for a GUID the library does not have', function () {
    Http::fake(['video.bunnycdn.com/*' => Http::response('', 404)]);

    expect(httpBunny()->videoStatus(GUID))->toBeNull();
});
