<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EnsureActiveApiUser;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\ResetAuthGuards;
use App\Support\Api\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\LostConnectionException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = env('TRUSTED_PROXIES');

        $middleware->trustProxies(
            at: is_string($trustedProxies) && trim($trustedProxies) !== ''
                ? array_values(array_filter(array_map('trim', explode(',', $trustedProxies))))
                : null,
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_PREFIX,
        );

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
        $renderDatabaseFailure = static function (Request $request): JsonResponse|HttpResponse {
            $status = Response::HTTP_SERVICE_UNAVAILABLE;
            $message = __('Layanan data sedang tidak tersedia. Silakan coba beberapa saat lagi.');

            if ($request->is('api/*') || $request->expectsJson()) {
                return ApiResponse::message($message, $status);
            }

            return response()->view('errors.database', [
                'message' => $message,
                'statusCode' => $status,
            ], $status);
        };

        $exceptions->render(fn (QueryException $exception, Request $request): JsonResponse|HttpResponse => $renderDatabaseFailure($request));

        $exceptions->render(fn (PDOException $exception, Request $request): JsonResponse|HttpResponse => $renderDatabaseFailure($request));

        $exceptions->render(fn (LostConnectionException $exception, Request $request): JsonResponse|HttpResponse => $renderDatabaseFailure($request));

        $exceptions->render(function (AuthorizationException $exception, Request $request): ?JsonResponse {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiResponse::message(__('Anda tidak memiliki akses untuk membuka data ini.'), Response::HTTP_FORBIDDEN);
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request): ?JsonResponse {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiResponse::message(__('Sesi login tidak valid atau sudah kedaluwarsa.'), Response::HTTP_UNAUTHORIZED);
        });

        $exceptions->render(function (ValidationException $exception, Request $request): ?JsonResponse {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiResponse::validation($exception->errors());
        });

        $exceptions->render(function (ModelNotFoundException $exception, Request $request): ?JsonResponse {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiResponse::notFound();
        });

        $exceptions->render(function (NotFoundHttpException $exception, Request $request): ?JsonResponse {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiResponse::notFound();
        });

        $exceptions->render(function (Throwable $exception, Request $request): JsonResponse|HttpResponse|null {
            if (config('app.debug') || $exception instanceof HttpExceptionInterface) {
                return null;
            }

            $message = __('Sistem sedang mengalami gangguan. Silakan coba beberapa saat lagi.');

            if ($request->is('api/*') || $request->expectsJson()) {
                return ApiResponse::message($message, Response::HTTP_INTERNAL_SERVER_ERROR);
            }

            return response()->view('errors.500', [
                'message' => $message,
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        });
    })->create();
