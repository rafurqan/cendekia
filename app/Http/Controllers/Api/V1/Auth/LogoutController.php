<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Services\ApiAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogoutController extends Controller
{
    public function __invoke(Request $request, ApiAuthService $authService): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return new JsonResponse([
                'message' => __('Sesi login tidak valid atau sudah kedaluwarsa.'),
            ], Response::HTTP_UNAUTHORIZED);
        }

        $authService->logout($user);

        return new JsonResponse([
            'message' => __('Logout berhasil.'),
        ], Response::HTTP_OK);
    }
}
