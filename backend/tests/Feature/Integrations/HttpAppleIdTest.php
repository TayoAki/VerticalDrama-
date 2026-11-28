<?php

declare(strict_types=1);

use App\Integrations\Apple\AppleIdUnavailable;
use App\Integrations\Apple\HttpAppleId;
use App\Integrations\Apple\InvalidIdentityToken;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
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

/*
 * Token revocation (Apple's account-deletion guidance), with Apple's REST API:
 * https://developer.apple.com/documentation/signinwithapplerestapi/generate-and-validate-tokens
 * and /revoke-tokens. Each request carries a client secret: a JWT signed
 * with the Sign in with Apple key (.p8, ES256), per
 * https://developer.apple.com/documentation/accountorganizationaldatasharing/creating-a-client-secret
 */

const APPLE_TEST_TEAM_ID = 'ABCDE12345';

const APPLE_TEST_KEY_ID = 'KEY1234567';

/**
 * A P-256 key pair like a Sign in with Apple .p8 key, made once per run.
 *
 * @return array{private: string, public: string}
 */
function appleSignInKey(): array
{
    static $made = null;
    if ($made !== null) {
        return $made;
    }

    $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
    openssl_pkey_export($key, $private);

    return $made = ['private' => $private, 'public' => openssl_pkey_get_details($key)['key']];
}

/** The adapter with the Sign in with Apple key configured, as the env would give it. */
function httpAppleIdWithKey(?string $privateKey = null): HttpAppleId
{
    return new HttpAppleId(
        audience: APPLE_TEST_BUNDLE_ID,
        cache: Cache::store(),
        teamId: APPLE_TEST_TEAM_ID,
        keyId: APPLE_TEST_KEY_ID,
        privateKey: $privateKey ?? appleSignInKey()['private'],
    );
}

/**
 * Whether a client secret is a JWT Apple accepts: ES256 under the key id,
 * from the team, about the app, for Apple, and valid for at most six months.
 */
function isAppleClientSecret(mixed $secret): bool
{
    if (! is_string($secret)) {
        return false;
    }
    $header = json_decode(JWT::urlsafeB64Decode(explode('.', $secret)[0]), true);
    JWT::$timestamp = now()->getTimestamp();
    try {
        $claims = (array) JWT::decode($secret, new Key(appleSignInKey()['public'], 'ES256'));
    } finally {
        JWT::$timestamp = null;
    }

    return $header === ['typ' => 'JWT', 'alg' => 'ES256', 'kid' => APPLE_TEST_KEY_ID]
        && $claims['iss'] === APPLE_TEST_TEAM_ID
        && $claims['sub'] === APPLE_TEST_BUNDLE_ID
        && $claims['aud'] === 'https://appleid.apple.com'
        && $claims['iat'] === now()->getTimestamp()
        && $claims['exp'] > now()->getTimestamp()
        && $claims['exp'] - $claims['iat'] <= 15_777_000;
}

it('exchanges an authorization code for a refresh token, with a client secret signed by the Sign in with Apple key', function () {
    Http::fake(['appleid.apple.com/auth/token' => Http::response([
        'access_token' => 'adg61.67Or9',
        'token_type' => 'Bearer',
        'expires_in' => 3600,
        'refresh_token' => 'rca7.lABoQ',
        'id_token' => 'eyJra.96sZg',
    ])]);

    expect(httpAppleIdWithKey()->refreshToken('c1a2b3.0.mrvz.authorization-code'))->toBe('rca7.lABoQ');

    Http::assertSent(fn ($request) => $request->method() === 'POST'
        && $request->url() === 'https://appleid.apple.com/auth/token'
        && $request->isForm()
        && $request['client_id'] === APPLE_TEST_BUNDLE_ID
        && $request['code'] === 'c1a2b3.0.mrvz.authorization-code'
        && $request['grant_type'] === 'authorization_code'
        && isAppleClientSecret($request['client_secret']));
});

it('reads a .p8 key written on one line, with \n for its line breaks', function () {
    Http::fake(['appleid.apple.com/auth/token' => Http::response(['refresh_token' => 'rca7.lABoQ'])]);
    $oneLine = str_replace("\n", '\n', appleSignInKey()['private']);

    expect(httpAppleIdWithKey($oneLine)->refreshToken('code'))->toBe('rca7.lABoQ');
    Http::assertSent(fn ($request) => $request->url() === 'https://appleid.apple.com/auth/token' && isAppleClientSecret($request['client_secret']));
});

it('revokes a refresh token', function () {
    Http::fake(['appleid.apple.com/auth/revoke' => Http::response('', 200)]);

    httpAppleIdWithKey()->revoke('rca7.lABoQ');

    Http::assertSent(fn ($request) => $request->method() === 'POST'
        && $request->url() === 'https://appleid.apple.com/auth/revoke'
        && $request->isForm()
        && $request['client_id'] === APPLE_TEST_BUNDLE_ID
        && $request['token'] === 'rca7.lABoQ'
        && $request['token_type_hint'] === 'refresh_token'
        && isAppleClientSecret($request['client_secret']));
});

it('neither exchanges nor revokes without the Sign in with Apple key', function () {
    expect(httpAppleId()->refreshToken('code'))->toBeNull();
    httpAppleId()->revoke('rca7.lABoQ');

    Http::assertNothingSent();
});

it('says Apple is unavailable when it refuses or can’t be reached', function (string $call, int $status) {
    Http::fake(['appleid.apple.com/auth/*' => Http::response(['error' => 'invalid_grant'], $status)]);

    $call === 'exchange' ? httpAppleIdWithKey()->refreshToken('an-expired-code') : httpAppleIdWithKey()->revoke('rca7.lABoQ');
})->throws(AppleIdUnavailable::class)->with([
    'a refused code' => ['exchange', 400],
    'the token endpoint down' => ['exchange', 503],
    'a refused revocation' => ['revoke', 400],
]);

it('says Apple is unavailable when its answer has no refresh token', function () {
    Http::fake(['appleid.apple.com/auth/token' => Http::response(['access_token' => 'adg61.67Or9'])]);

    httpAppleIdWithKey()->refreshToken('code');
})->throws(AppleIdUnavailable::class);
