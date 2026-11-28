<?php

declare(strict_types=1);

use App\Integrations\Apple\AppleIdUnavailable;
use App\Integrations\Apple\HttpAppleId;
use App\Integrations\Apple\InvalidIdentityToken;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/*
 * The real Sign in with Apple adapter. Apple's key set is the one recorded
 * from https://appleid.apple.com/auth/keys (tests/Fixtures/Apple/keys.json),
 * plus a key this test makes, since only a key we hold can sign a token.
 * Everything else uses FakeAppleId.
 */

const APPLE_TEST_BUNDLE_ID = 'com.headcanon.app';

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00:00');
    Cache::flush();
    $this->signingKey = appleTestKey('test-key-1');
    // Whatever serveAppleKeys() last set, at Apple's key set URL.
    Http::fake(['appleid.apple.com/auth/keys' => fn () => test()->appleKeys]);
    serveAppleKeys($this->signingKey);
});

/**
 * An RSA key pair, and its public half as a JWK under `$kid`.
 *
 * @return array{kid: string, private: string, jwk: array<string, string>}
 */
function appleTestKey(string $kid): array
{
    // Making an RSA key is slow, so each test run makes one per key id.
    static $made = [];
    if (isset($made[$kid])) {
        return $made[$kid];
    }

    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $private);
    $rsa = openssl_pkey_get_details($key)['rsa'];

    return $made[$kid] = ['kid' => $kid, 'private' => $private, 'jwk' => [
        'kty' => 'RSA',
        'kid' => $kid,
        'use' => 'sig',
        'alg' => 'RS256',
        'n' => JWT::urlsafeB64Encode($rsa['n']),
        'e' => JWT::urlsafeB64Encode($rsa['e']),
    ]];
}

/**
 * Serves Apple's recorded keys plus these.
 *
 * @param  array{jwk: array<string, string>}  ...$keys
 */
function serveAppleKeys(array ...$keys): void
{
    $recorded = json_decode(file_get_contents(base_path('tests/Fixtures/Apple/keys.json')), true, flags: JSON_THROW_ON_ERROR);
    $recorded['keys'] = [...$recorded['keys'], ...array_column($keys, 'jwk')];

    test()->appleKeys = Http::response($recorded);
}

/**
 * An identity token like Apple's, signed with `$key`.
 *
 * @param  array{kid: string, private: string}  $key
 * @param  array<string, mixed>  $claims
 */
function appleIdentityToken(array $key, array $claims = [], string $alg = 'RS256'): string
{
    return JWT::encode([
        'iss' => 'https://appleid.apple.com',
        'aud' => APPLE_TEST_BUNDLE_ID,
        'exp' => now()->addMinutes(10)->getTimestamp(),
        'iat' => now()->getTimestamp(),
        'sub' => '001234.0123456789abcdef0123456789abcdef.1234',
        'email' => 'fan@privaterelay.appleid.com',
        'email_verified' => true,
        'is_private_email' => true,
        'auth_time' => now()->getTimestamp(),
        'nonce_supported' => true,
        ...$claims,
    ], $key['private'], $alg, $key['kid']);
}

function httpAppleId(): HttpAppleId
{
    return new HttpAppleId(audience: APPLE_TEST_BUNDLE_ID, cache: Cache::store());
}

it('reads the Apple identity from a token Apple signed for the app', function () {
    $identity = httpAppleId()->verify(appleIdentityToken($this->signingKey));

    expect($identity->sub)->toBe('001234.0123456789abcdef0123456789abcdef.1234')
        ->and($identity->email)->toBe('fan@privaterelay.appleid.com');
    Http::assertSent(fn ($request) => $request->method() === 'GET' && $request->url() === 'https://appleid.apple.com/auth/keys');
});

it('reads a token without an email as having none', function () {
    $token = appleIdentityToken($this->signingKey, ['email' => null]);

    expect(httpAppleId()->verify($token)->email)->toBeNull();
});

it('refuses a token that isn’t for this app, from Apple, signed by Apple or current', function (Closure $token) {
    httpAppleId()->verify($token($this->signingKey));
})->throws(InvalidIdentityToken::class)->with([
    'issued to another app' => fn (array $key) => appleIdentityToken($key, ['aud' => 'com.example.other']),
    'issued by someone else' => fn (array $key) => appleIdentityToken($key, ['iss' => 'https://example.com']),
    'expired' => fn (array $key) => appleIdentityToken($key, ['exp' => now()->subSecond()->getTimestamp()]),
    'without an expiry' => fn (array $key) => appleIdentityToken($key, ['exp' => null]),
    'issued in the future' => fn (array $key) => appleIdentityToken($key, ['iat' => now()->addHour()->getTimestamp()]),
    'naming nobody' => fn (array $key) => appleIdentityToken($key, ['sub' => '']),
    'signed by another key under Apple’s key id' => fn (array $key) => appleIdentityToken(['kid' => $key['kid'], 'private' => appleTestKey('x')['private']]),
    'signed with HMAC' => fn (array $key) => JWT::encode(['iss' => 'https://appleid.apple.com', 'aud' => APPLE_TEST_BUNDLE_ID, 'exp' => now()->addHour()->getTimestamp(), 'sub' => 'x'], str_repeat('s', 64), 'HS256', $key['kid']),
    'not a token' => fn () => 'not-a-token',
    'tampered with' => fn (array $key) => (function () use ($key) {
        [$header, , $signature] = explode('.', appleIdentityToken($key));

        return $header.'.'.JWT::urlsafeB64Encode(json_encode(['iss' => 'https://appleid.apple.com', 'aud' => APPLE_TEST_BUNDLE_ID, 'exp' => now()->addHour()->getTimestamp(), 'sub' => 'someone-else'])).'.'.$signature;
    })(),
]);

it('accepts a token as of the app’s clock, not the machine’s', function () {
    $token = appleIdentityToken($this->signingKey);

    $this->travel(9)->minutes();
    expect(httpAppleId()->verify($token)->sub)->not->toBeEmpty();

    $this->travel(2)->minutes();
    expect(fn () => httpAppleId()->verify($token))->toThrow(InvalidIdentityToken::class);
});

it('fetches Apple’s keys once a day', function () {
    httpAppleId()->verify(appleIdentityToken($this->signingKey));
    httpAppleId()->verify(appleIdentityToken($this->signingKey));
    Http::assertSentCount(1);

    $this->travel(86_401)->seconds();
    httpAppleId()->verify(appleIdentityToken($this->signingKey));
    Http::assertSentCount(2);
});

it('fetches the keys again for a key it hasn’t seen, once Apple has rotated them', function () {
    httpAppleId()->verify(appleIdentityToken($this->signingKey));
    $rotated = appleTestKey('test-key-2');
    serveAppleKeys($this->signingKey, $rotated);

    $this->travel(6)->minutes();
    expect(httpAppleId()->verify(appleIdentityToken($rotated))->sub)->not->toBeEmpty();
    Http::assertSentCount(2);
});

it('doesn’t fetch the keys again within minutes for a key it hasn’t seen', function () {
    httpAppleId()->verify(appleIdentityToken($this->signingKey));

    $this->travel(1)->minute();
    expect(fn () => httpAppleId()->verify(appleIdentityToken(appleTestKey('made-up'))))->toThrow(InvalidIdentityToken::class);
    Http::assertSentCount(1);
});

it('says Apple is unavailable when its keys can’t be fetched', function (int $status) {
    test()->appleKeys = Http::response('', $status);

    httpAppleId()->verify(appleIdentityToken($this->signingKey));
})->throws(AppleIdUnavailable::class)->with([500, 503]);
