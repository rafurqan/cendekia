<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveApiUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->status === UserStatus::Active) {
            return $next($request);
        }

        $user->currentAccessToken()?->delete();
        $user->apiRefreshTokens()->whereNull('revoked_at')->update([
            'revoked_at' => now(),
        ]);

        return new JsonResponse([
            'message' => __('Akun Anda tidak aktif. Silakan hubungi administrator.'),
        ], Response::HTTP_FORBIDDEN);
    }
}
