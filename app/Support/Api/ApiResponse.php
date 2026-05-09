<?php

namespace App\Support\Api;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class ApiResponse
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public static function data(mixed $data, int $status = Response::HTTP_OK, array $meta = [], ?string $message = null): JsonResponse
    {
        $payload = ['data' => $data];

        if ($message !== null) {
            $payload['message'] = $message;
        }

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return new JsonResponse($payload, $status);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    public static function message(string $message, int $status = Response::HTTP_OK, array $extra = []): JsonResponse
    {
        return new JsonResponse([
            'message' => $message,
            ...$extra,
        ], $status);
    }

    /**
     * @param  array<string, mixed>  $errors
     */
    public static function validation(array $errors, ?string $message = null): JsonResponse
    {
        return self::message($message ?? __('Validasi gagal.'), Response::HTTP_UNPROCESSABLE_ENTITY, [
            'errors' => $errors,
        ]);
    }

    public static function notFound(?string $message = null): JsonResponse
    {
        return self::message($message ?? __('Data atau endpoint tidak ditemukan.'), Response::HTTP_NOT_FOUND);
    }
}
