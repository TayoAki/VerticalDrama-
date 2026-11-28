<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Viewers\SignOut;
use App\Http\Controllers\Controller;
use App\Models\Viewer;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response;

/**
 * POST /api/v1/auth/sign-out: revokes the token this phone signed in with.
 */
final class SignOutController extends Controller
{
    public function __invoke(#[CurrentUser('sanctum')] Viewer $viewer, SignOut $signOut): Response
    {
        $signOut($viewer);

        return response()->noContent();
    }
}
