<?php

declare(strict_types=1);

namespace App\Domain\Viewers;

use App\Integrations\Apple\AppleId;
use App\Integrations\Apple\AppleIdentity;
use App\Integrations\Apple\AppleIdUnavailable;
use App\Integrations\Apple\InvalidIdentityToken;
use App\Models\Viewer;
use Illuminate\Support\Facades\Log;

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
 *
 * The authorization code Apple's sheet gives the app with the identity token
 * is exchanged for a refresh token, kept (encrypted) so that deleting the
 * account can revoke the sign-in, as Apple asks (`DeleteViewer`). That step
 * never stops a sign-in: without the Sign in with Apple key, or if Apple
 * refuses the code, the Viewer is signed in all the same.
 */
final readonly class SignInWithApple
{
    public function __construct(private AppleId $appleId, private MergeViewers $mergeViewers) {}

    /**
     * @throws InvalidIdentityToken
     * @throws AppleIdUnavailable when Apple's keys can't be fetched
     * @throws SignedInAsSomeoneElse when this Viewer is already linked to another Apple identity
     */
    public function __invoke(Viewer $current, string $identityToken, ?string $authorizationCode = null): Registration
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
        if ($authorizationCode !== null) {
            $this->keepRefreshToken($viewer, $authorizationCode);
        }

        return new Registration($viewer, $viewer->createToken('app')->plainTextToken);
    }

    private function keepRefreshToken(Viewer $viewer, string $authorizationCode): void
    {
        try {
            $refreshToken = $this->appleId->refreshToken($authorizationCode);
        } catch (AppleIdUnavailable $exception) {
            Log::warning('Apple didn’t exchange a Sign in with Apple code, so the account can’t revoke it.', ['error' => $exception->getMessage()]);

            return;
        }

        if ($refreshToken !== null) {
            $viewer->forceFill(['apple_refresh_token' => $refreshToken])->save();
        }
    }

    private static function link(Viewer $viewer, AppleIdentity $identity): Viewer
    {
        // Only a verified identity token sets these, so they aren't mass assignable.
        $viewer->forceFill(['apple_sub' => $identity->sub, 'email' => $identity->email ?? $viewer->email])->save();

        return $viewer;
    }
}
