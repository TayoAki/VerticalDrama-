<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Viewer;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * POST /api/v1/auth/sign-out: revokes the token this phone signed in with.
 * The account stays signed in on other phones. The app then starts this
 * phone afresh as a new anonymous Viewer, under a new install id.
 */
final class SignOutController extends Controller
{
    public function __invoke(#[CurrentUser('sanctum')] Viewer $viewer): Response
    {
        $token = $viewer->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->noContent();
    }
}
