<?php

declare(strict_types=1);

namespace App\Integrations\Apple;

/**
 * Who an identity token says the person is.
 */
final readonly class AppleIdentity
{
    public function __construct(
        /** Apple's stable user id for this app (the token's `sub`). */
        public string $sub,
        /** The address the person shared, maybe an Apple private relay one; null if the token has none. */
        public ?string $email,
    ) {}
}
