<?php

declare(strict_types=1);

namespace App\Integrations\Apple;

/**
 * Sign in with Apple. Its identity tokens (the signed JWT the app gets from
 * Apple's sheet and sends to `POST /auth/apple`) prove who signed in, and
 * Apple's REST API trades the authorization code that comes with one for a
 * refresh token, which revokes the sign-in when the account is deleted.
 * `HttpAppleId` talks to Apple; tests use `FakeAppleId`.
 */
interface AppleId
{
    /**
     * The Apple identity the token proves, once its signature, issuer,
     * audience (the iOS bundle id) and expiry check out.
     *
     * @throws InvalidIdentityToken when it isn't a valid token for this app
     * @throws AppleIdUnavailable when Apple's keys can't be fetched
     */
    public function verify(string $identityToken): AppleIdentity;

    /**
     * Exchanges an authorization code (single use, valid for five minutes) for
     * the refresh token `revoke()` takes. Null while the Sign in with Apple
     * key isn't configured.
     *
     * @throws AppleIdUnavailable when Apple refuses the code or can't be reached
     */
    public function refreshToken(string $authorizationCode): ?string;

    /**
     * Revokes the person's sign-in to the app, by a refresh token from
     * `refreshToken()`. Does nothing while the key isn't configured.
     *
     * @throws AppleIdUnavailable when Apple refuses or can't be reached
     */
    public function revoke(string $refreshToken): void;
}
