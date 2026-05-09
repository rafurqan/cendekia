<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\AuthUserResource;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return ApiResponse::message(__('Sesi login tidak valid atau sudah kedaluwarsa.'), Response::HTTP_UNAUTHORIZED);
        }

        return ApiResponse::data([
            'user' => new AuthUserResource($user->loadMissing('roles', 'permissions')),
        ], Response::HTTP_OK);
    }
}
