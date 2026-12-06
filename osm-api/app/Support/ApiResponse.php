<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

final class ApiResponse
{
    public static function success(mixed $data, string|array $message, int $httpStatus = 200): JsonResponse
    {
        if ($data instanceof ResourceCollection) {
            $resourceResponse = $data->toResponse(request())->getData(true);
            $data = ['data' => $resourceResponse['data'] ?? []];
            foreach ($resourceResponse['meta'] ?? [] as $key => $value) {
                if ($key !== 'links') {
                    $data[$key] = $value;
                }
            }
            $data['links'] = $resourceResponse['links'] ?? [];
        } elseif ($data instanceof JsonResource) {
            $data = $data->resolve(request());
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $httpStatus);
    }

    public static function error(string $message, mixed $data = null, int $httpStatus = 400): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => $data,
        ], $httpStatus);
    }
}
