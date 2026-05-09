<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Auth\LoginRequest;
use App\Http\Resources\Api\AuthUserResource;
use App\Services\ApiAuthService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class LoginController extends Controller
{
    public function __invoke(LoginRequest $request, ApiAuthService $authService): JsonResponse
    {
        $payload = $authService->login(
            email: $request->string('email')->toString(),
            password: $request->string('password')->toString(),
            deviceName: $request->string('device_name')->toString(),
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return ApiResponse::data([
            'user' => new AuthUserResource($payload['user']),
            'access_token' => $payload['access_token'],
            'refresh_token' => $payload['refresh_token'],
            'token_type' => $payload['token_type'],
            'access_token_expires_in' => $payload['access_token_expires_in'],
            'refresh_token_expires_in' => $payload['refresh_token_expires_in'],
        ], Response::HTTP_OK);
    }
}
