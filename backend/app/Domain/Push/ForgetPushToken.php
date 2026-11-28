<?php

declare(strict_types=1);

namespace App\Domain\Push;

use App\Models\PushToken;
use App\Models\Viewer;

/**
 * Stops a Viewer's pushes to one of their devices. A token they don't hold
 * (unknown, or another Viewer's) is left alone.
 */
final class ForgetPushToken
{
    public function __invoke(Viewer $viewer, string $token): void
    {
        PushToken::query()->whereBelongsTo($viewer)->where('token', $token)->delete();
    }
}
