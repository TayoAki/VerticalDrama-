<?php

declare(strict_types=1);

namespace App\Domain\Viewers;

use App\Models\Viewer;

/**
 * Registers an app install as an anonymous Viewer (ADR 0005).
 *
 * Idempotent per install: registering the same install again returns the same
 * Viewer with a new token. Earlier tokens stay valid, because a Viewer linked
 * with Sign in with Apple can be signed in on more than one device.
 */
final class RegisterViewer
{
    public function __invoke(string $installId): Registration
    {
        $viewer = Viewer::firstOrCreate(['install_id' => $installId]);

        return new Registration(
            viewer: $viewer,
            token: $viewer->createToken('app')->plainTextToken,
        );
    }
}
