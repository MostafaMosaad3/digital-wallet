<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait Responses
{
    public function success(int $status, string $message, array|object|null $data = null): JsonResponse
    {
        return response()->json([
            'status' => $status,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    public function error(int $status, string $message, array|object|null $data = null): JsonResponse
    {
        return response()->json([
            'status' => $status,
            'message' => $message,
            'data' => $data,
        ], $status);
    }
}
