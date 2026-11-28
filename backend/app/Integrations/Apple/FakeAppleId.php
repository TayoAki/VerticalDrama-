<?php

declare(strict_types=1);

namespace App\Integrations\Apple;

/**
 * Sign in with Apple for tests. `tokenFor()` issues an identity token for an
 * Apple identity, and any other token is invalid. `goDown()` makes every later
 * check fail, as if Apple's keys couldn't be fetched.
 *
 * `authorizationCodeFor()` issues a code that `refreshToken()` exchanges for
 * `refreshTokenFor($code)`; `revoked()` lists the refresh tokens revoked so
 * far. `withoutSignInKey()` acts as if the Sign in with Apple key isn't in
 * the env, and `refuseTokenRequests()` as if Apple refused every exchange and
 * revocation.
 */
final class FakeAppleId implements AppleId
{
    /** @var array<string, AppleIdentity> */
    private array $tokens = [];

    /** @var array<string, string> the sub each authorization code was issued for */
    private array $codes = [];

    /** @var list<string> */
    private array $revoked = [];

    private bool $down = false;

    private bool $configured = true;

    private bool $refusing = false;

    public function tokenFor(string $sub, ?string $email = null): string
    {
        $token = 'fake-apple-identity-token-'.(count($this->tokens) + 1);
        $this->tokens[$token] = new AppleIdentity($sub, $email);

        return $token;
    }

    public function goDown(): void
    {
        $this->down = true;
    }

    public function authorizationCodeFor(string $sub): string
    {
        $code = 'fake-apple-authorization-code-'.(count($this->codes) + 1);
        $this->codes[$code] = $sub;

        return $code;
    }

    /** The refresh token Apple gives for a code from `authorizationCodeFor()`. */
    public function refreshTokenFor(string $code): string
    {
        return "fake-apple-refresh-token-for-{$code}";
    }

    public function withoutSignInKey(): void
    {
        $this->configured = false;
    }

    public function refuseTokenRequests(): void
    {
        $this->refusing = true;
    }

    /**
     * @return list<string>
     */
    public function revoked(): array
    {
        return $this->revoked;
    }

    public function verify(string $identityToken): AppleIdentity
    {
        if ($this->down) {
            throw new AppleIdUnavailable('Apple is down.');
        }

        return $this->tokens[$identityToken] ?? throw new InvalidIdentityToken('Apple never issued this token.');
    }

    public function refreshToken(string $authorizationCode): ?string
    {
        if (! $this->configured) {
            return null;
        }
        if ($this->refusing || ! isset($this->codes[$authorizationCode])) {
            throw new AppleIdUnavailable('Apple refused the authorization code.');
        }

        return $this->refreshTokenFor($authorizationCode);
    }

    public function revoke(string $refreshToken): void
    {
        if (! $this->configured) {
            return;
        }
        if ($this->refusing) {
            throw new AppleIdUnavailable('Apple refused to revoke the token.');
        }

        $this->revoked[] = $refreshToken;
    }
}
