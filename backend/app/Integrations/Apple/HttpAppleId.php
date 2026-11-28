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
use Illuminate\Http\Client\Response;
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
 *
 * With the Sign in with Apple key (Team ID, key id and the .p8), it also
 * exchanges authorization codes for refresh tokens and revokes them, through
 * Apple's REST API. Each request carries a client secret: a short-lived JWT
 * signed with that key (ES256).
 * https://developer.apple.com/documentation/signinwithapplerestapi/generate-and-validate-tokens
 * https://developer.apple.com/documentation/signinwithapplerestapi/revoke-tokens
 * https://developer.apple.com/documentation/accountorganizationaldatasharing/creating-a-client-secret
 */
final readonly class HttpAppleId implements AppleId
{
    public const string ISSUER = 'https://appleid.apple.com';

    public const string KEYS_URL = 'https://appleid.apple.com/auth/keys';

    public const string TOKEN_URL = 'https://appleid.apple.com/auth/token';

    public const string REVOKE_URL = 'https://appleid.apple.com/auth/revoke';

    /** A client secret lasts five minutes: each one signs a single request (Apple allows up to six months). */
    private const int CLIENT_SECRET_SECONDS = 300;

    private const string CACHE_KEY = 'apple-id:keys';

    private const int CACHE_SECONDS = 86_400;

    private const int REFETCH_AFTER_SECONDS = 300;

    private const int TIMEOUT_SECONDS = 10;

    public function __construct(
        /** The iOS bundle id: the `aud` of every token Apple issues to the app, and its REST API client id. */
        private string $audience,
        private Cache $cache,
        /** The Sign in with Apple key, for the REST API; all three, or none. */
        private ?string $teamId = null,
        private ?string $keyId = null,
        private ?string $privateKey = null,
    ) {}

    public function refreshToken(string $authorizationCode): ?string
    {
        $clientSecret = $this->clientSecret();
        if ($clientSecret === null) {
            return null;
        }

        $refreshToken = $this->post(self::TOKEN_URL, [
            'client_id' => $this->audience,
            'client_secret' => $clientSecret,
            'code' => $authorizationCode,
            'grant_type' => 'authorization_code',
        ])->json('refresh_token');

        return is_string($refreshToken) && $refreshToken !== ''
            ? $refreshToken
            : throw new AppleIdUnavailable('Apple’s answer had no refresh token.');
    }

    public function revoke(string $refreshToken): void
    {
        $clientSecret = $this->clientSecret();
        if ($clientSecret === null) {
            return;
        }

        $this->post(self::REVOKE_URL, [
            'client_id' => $this->audience,
            'client_secret' => $clientSecret,
            'token' => $refreshToken,
            'token_type_hint' => 'refresh_token',
        ]);
    }

    /**
     * A client secret for the REST API, or null without the Sign in with
     * Apple key. The key may come on one line with `\n` for its line breaks,
     * as an env value often does.
     */
    private function clientSecret(): ?string
    {
        if (blank($this->teamId) || blank($this->keyId) || blank($this->privateKey)) {
            return null;
        }

        $now = CarbonImmutable::now()->getTimestamp();

        return JWT::encode([
            'iss' => $this->teamId,
            'iat' => $now,
            'exp' => $now + self::CLIENT_SECRET_SECONDS,
            'aud' => self::ISSUER,
            'sub' => $this->audience,
        ], str_replace('\n', "\n", $this->privateKey), 'ES256', $this->keyId);
    }

    /**
     * @param  array<string, string>  $form
     *
     * @throws AppleIdUnavailable
     */
    private function post(string $url, array $form): Response
    {
        try {
            return Http::asForm()->acceptJson()->timeout(self::TIMEOUT_SECONDS)->post($url, $form)->throw();
        } catch (ConnectionException|RequestException $exception) {
            throw new AppleIdUnavailable($exception->getMessage(), previous: $exception);
        }
    }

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
