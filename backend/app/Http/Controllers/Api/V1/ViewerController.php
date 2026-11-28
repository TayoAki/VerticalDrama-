<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Viewers\RegisterViewer;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RegisterViewerRequest;
use App\Http\Resources\V1\ViewerResource;
use Illuminate\Http\JsonResponse;

final class ViewerController extends Controller
{
    public function store(RegisterViewerRequest $request, RegisterViewer $registerViewer): JsonResponse
    {
        $registration = $registerViewer($request->string('install_id')->toString());

        return response()->json([
            'viewer' => ViewerResource::make($registration->viewer),
            'token' => $registration->token,
        ], 201);
    }
}
