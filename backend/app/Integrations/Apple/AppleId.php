<?php

declare(strict_types=1);

namespace App\Integrations\Apple;

/**
 * Sign in with Apple's identity tokens: the signed JWT the app gets from
 * Apple's sheet and sends to `POST /auth/apple`. `HttpAppleId` checks them
 * against Apple's published keys; tests use `FakeAppleId`.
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
}
