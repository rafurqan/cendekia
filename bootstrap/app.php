<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EnsureActiveApiUser;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\ResetAuthGuards;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(AddSecurityHeaders::class);

        $middleware->alias([
            'active.api-user' => EnsureActiveApiUser::class,
            'active.user' => EnsureActiveUser::class,
            'password.change.required' => EnsurePasswordIsChanged::class,
            'reset.auth-guards' => ResetAuthGuards::class,
        ]);
        $middleware->prependToPriorityList(Authenticate::class, ResetAuthGuards::class);
        $middleware->appendToPriorityList(Authenticate::class, EnsureActiveApiUser::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (AuthenticationException $exception, Request $request): ?JsonResponse {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return new JsonResponse([
                'message' => __('Sesi login tidak valid atau sudah kedaluwarsa.'),
            ], Response::HTTP_UNAUTHORIZED);
        });
    })->create();
