<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Push\ForgetPushToken;
use App\Domain\Push\RegisterPushToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RegisterPushTokenRequest;
use App\Models\Viewer;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response;

final class PushTokenController extends Controller
{
    public function update(RegisterPushTokenRequest $request, #[CurrentUser('sanctum')] Viewer $viewer, RegisterPushToken $registerPushToken): Response
    {
        $registerPushToken($viewer, $request->token(), $request->platform());

        return response()->noContent();
    }

    /** Idempotent: a token that is already gone, or was never this Viewer's, answers 204 too. */
    public function destroy(string $token, #[CurrentUser('sanctum')] Viewer $viewer, ForgetPushToken $forgetPushToken): Response
    {
        $forgetPushToken($viewer, $token);

        return response()->noContent();
    }
}
