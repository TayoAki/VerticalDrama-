<?php

declare(strict_types=1);

namespace App\Domain\Viewers;

use App\Integrations\Apple\AppleId;
use App\Integrations\Apple\AppleIdentity;
use App\Integrations\Apple\AppleIdUnavailable;
use App\Integrations\Apple\InvalidIdentityToken;
use App\Models\Viewer;

/**
 * Sign in with Apple (ADR 0005): links the Viewer on this phone to the Apple
 * identity an identity token proves, so their Plus, My List and progress
 * follow them to a new phone.
 *
 * - A new Apple identity is linked to the current Viewer, who stays who they were.
 * - An identity already linked to another Viewer means the person has used
 *   Headcanon before: that Viewer wins, and the anonymous Viewer on this
 *   phone merges into it (`MergeViewers`).
 * - Signing in again as the same identity changes nothing.
 *
 * Either way the answer carries a new token for the Viewer the phone is now.
 */
final readonly class SignInWithApple
{
    public function __construct(private AppleId $appleId, private MergeViewers $mergeViewers) {}

    /**
     * @throws InvalidIdentityToken
     * @throws AppleIdUnavailable
     * @throws SignedInAsSomeoneElse when this Viewer is already linked to another Apple identity
     */
    public function __invoke(Viewer $current, string $identityToken): Registration
    {
        $identity = $this->appleId->verify($identityToken);
        $linked = Viewer::query()->where('apple_sub', $identity->sub)->first();

        if ($current->isSignedIn() && $current->apple_sub !== $identity->sub) {
            throw new SignedInAsSomeoneElse;
        }

        $viewer = match (true) {
            $linked === null, $linked->is($current) => self::link($current, $identity),
            default => ($this->mergeViewers)($current, into: $linked),
        };

        return new Registration($viewer, $viewer->createToken('app')->plainTextToken);
    }

    private static function link(Viewer $viewer, AppleIdentity $identity): Viewer
    {
        // Only a verified identity token sets these, so they aren't mass assignable.
        $viewer->forceFill(['apple_sub' => $identity->sub, 'email' => $identity->email ?? $viewer->email])->save();

        return $viewer;
    }
}
