<?php

declare(strict_types=1);

namespace App\Domain\Viewers;

use App\Models\Viewer;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Signs one phone out: the token it signed in with stops working, and the
 * account stays signed in on other phones. The app then starts this phone
 * afresh as a new anonymous Viewer, under a new install id.
 */
final class SignOut
{
    public function __invoke(Viewer $viewer): void
    {
        $token = $viewer->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }
}
