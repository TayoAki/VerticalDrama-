<?php

declare(strict_types=1);

namespace App\Integrations\Apple;

use Carbon\CarbonImmutable;
use DomainException;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use stdClass;
use UnexpectedValueException;

/**
 * Checks Sign in with Apple identity tokens against Apple's published keys
 * (JWKS), with firebase/php-jwt: an RS256 signature by one of those keys, the
 * issuer `https://appleid.apple.com`, the audience (the iOS bundle id, which
 * is the client id of a native app) and the expiry, on the app's clock.
 * https://developer.apple.com/documentation/signinwithapple/verifying-a-user
 *
 * The keys are cached for a day. A token signed with a key that isn't in the
 * cache (Apple rotated its keys) fetches them again, at most every few
 * minutes, so made-up key ids can't make every request call Apple.
 */
final readonly class HttpAppleId implements AppleId
{
    public const string ISSUER = 'https://appleid.apple.com';

    public const string KEYS_URL = 'https://appleid.apple.com/auth/keys';

    private const string CACHE_KEY = 'apple-id:keys';

    private const int CACHE_SECONDS = 86_400;

    private const int REFETCH_AFTER_SECONDS = 300;

    private const int TIMEOUT_SECONDS = 10;

    public function __construct(
        /** The iOS bundle id: the `aud` of every token Apple issues to the app. */
        private string $audience,
        private Cache $cache,
    ) {}

    public function verify(string $identityToken): AppleIdentity
    {
        $claims = $this->decode($identityToken);

        if (($claims->iss ?? null) !== self::ISSUER) {
            throw new InvalidIdentityToken('The token wasn’t issued by Apple.');
        }
        if (! in_array($this->audience, (array) ($claims->aud ?? []), true)) {
            throw new InvalidIdentityToken('The token was issued to another app.');
        }
        // The library only checks an expiry that is there; Apple's tokens always have one.
        if (! isset($claims->exp)) {
            throw new InvalidIdentityToken('The token has no expiry.');
        }
        if (! is_string($claims->sub ?? null) || $claims->sub === '') {
            throw new InvalidIdentityToken('The token names nobody.');
        }

        return new AppleIdentity($claims->sub, is_string($claims->email ?? null) ? $claims->email : null);
    }

    /** The token's claims, once its signature, `nbf`, `iat` and `exp` check out. */
    private function decode(string $identityToken): stdClass
    {
        $keys = $this->keys();
        if (! array_key_exists($this->keyIdOf($identityToken), $keys['keys'])) {
            $keys = $this->keys(refetch: $keys['fetched_at'] < CarbonImmutable::now()->getTimestamp() - self::REFETCH_AFTER_SECONDS);
        }

        // Expiry is checked on the app's clock, which tests freeze.
        $previous = JWT::$timestamp;
        JWT::$timestamp = CarbonImmutable::now()->getTimestamp();
        try {
            return JWT::decode($identityToken, JWK::parseKeySet(['keys' => array_values($keys['keys'])], 'RS256'));
        } catch (UnexpectedValueException|InvalidArgumentException|DomainException $exception) {
            // Covers a bad signature, an expired or not-yet-valid token, an unknown key and garbage.
            throw new InvalidIdentityToken($exception->getMessage(), previous: $exception);
        } finally {
            JWT::$timestamp = $previous;
        }
    }

    /** The `kid` in the token's header, read only to pick a key. */
    private function keyIdOf(string $identityToken): string
    {
        $header = json_decode(JWT::urlsafeB64Decode(explode('.', $identityToken)[0]), true);

        return is_array($header) && is_string($header['kid'] ?? null) ? $header['kid'] : '';
    }

    /**
     * Apple's keys by key id, and when they were fetched.
     *
     * @return array{keys: array<string, array<string, mixed>>, fetched_at: int}
     */
    private function keys(bool $refetch = false): array
    {
        if ($refetch) {
            $this->cache->forget(self::CACHE_KEY);
        }

        return $this->cache->remember(self::CACHE_KEY, self::CACHE_SECONDS, function () {
            try {
                $jwks = Http::acceptJson()->timeout(self::TIMEOUT_SECONDS)->get(self::KEYS_URL)->throw()->json();
            } catch (ConnectionException|RequestException $exception) {
                throw new AppleIdUnavailable($exception->getMessage(), previous: $exception);
            }
            if (! is_array($jwks['keys'] ?? null)) {
                throw new AppleIdUnavailable('Apple’s keys came back in a shape we don’t know.');
            }

            $keys = [];
            foreach ($jwks['keys'] as $key) {
                if (is_array($key) && is_string($key['kid'] ?? null)) {
                    $keys[$key['kid']] = $key;
                }
            }

            return ['keys' => $keys, 'fetched_at' => CarbonImmutable::now()->getTimestamp()];
        });
    }
}
