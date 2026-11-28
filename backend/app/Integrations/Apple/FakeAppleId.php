<?php

declare(strict_types=1);

namespace App\Integrations\Apple;

/**
 * Sign in with Apple for tests. `tokenFor()` issues an identity token for an
 * Apple identity, and any other token is invalid. `goDown()` makes every later
 * check fail, as if Apple's keys couldn't be fetched.
 */
final class FakeAppleId implements AppleId
{
    /** @var array<string, AppleIdentity> */
    private array $tokens = [];

    private bool $down = false;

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

    public function verify(string $identityToken): AppleIdentity
    {
        if ($this->down) {
            throw new AppleIdUnavailable('Apple is down.');
        }

        return $this->tokens[$identityToken] ?? throw new InvalidIdentityToken('Apple never issued this token.');
    }
}
