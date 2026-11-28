<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Viewers\SignedInAsSomeoneElse;
use App\Domain\Viewers\SignInWithApple;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SignInWithAppleRequest;
use App\Http\Resources\V1\ViewerResource;
use App\Integrations\Apple\AppleIdUnavailable;
use App\Integrations\Apple\InvalidIdentityToken;
use App\Models\Viewer;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * POST /api/v1/auth/apple: the Viewer this phone is once signed in with
 * Apple, and a token for them.
 */
final class SignInWithAppleController extends Controller
{
    public function __invoke(SignInWithAppleRequest $request, #[CurrentUser('sanctum')] Viewer $viewer, SignInWithApple $signIn): JsonResponse
    {
        try {
            $registration = $signIn($viewer, $request->identityToken(), $request->authorizationCode());
        } catch (InvalidIdentityToken) {
            // Not a 401, which tells the app its own token was refused.
            throw ValidationException::withMessages(['identity_token' => 'Sign in with Apple didn’t work. Try again.']);
        } catch (AppleIdUnavailable) {
            abort(503, 'Couldn’t reach Apple. Try again.');
        } catch (SignedInAsSomeoneElse) {
            abort(409, 'You’re signed in with another Apple ID. Sign out first.');
        }

        return response()->json([
            'viewer' => ViewerResource::make($registration->viewer),
            'token' => $registration->token,
        ]);
    }
}
