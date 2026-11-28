<?php

declare(strict_types=1);

namespace App\Domain\Push;

use App\Models\PushToken;
use App\Models\Viewer;

/**
 * Records that a Viewer uses the app on the device with this push token, so
 * the device gets their pushes. Idempotent. A token is one device, so one
 * registered by another Viewer before (a reinstall, or a phone that changed
 * hands) moves to this one.
 */
final class RegisterPushToken
{
    public function __invoke(Viewer $viewer, string $token, string $platform): void
    {
        $now = now();

        // One statement, so two registrations at once can't both insert.
        PushToken::query()->upsert(
            [['token' => $token, 'viewer_id' => $viewer->id, 'platform' => $platform, 'created_at' => $now, 'updated_at' => $now]],
            uniqueBy: ['token'],
            update: ['viewer_id', 'platform', 'updated_at'],
        );
    }
}
