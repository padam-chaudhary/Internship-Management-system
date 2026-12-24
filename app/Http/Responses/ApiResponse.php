<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;

/**
 * Standard JSON shapes from docs/error-handling.md §8–§9 so they never drift.
 */
final class ApiResponse
{
    public static function success(mixed $data = [], string $message = 'Operation completed successfully.', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data === [] ? new \stdClass() : $data,
        ], $status);
    }

    public static function error(string $message, int $status, array $errors = []): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors'  => $errors === [] ? new \stdClass() : $errors,
        ], $status);
    }
}
