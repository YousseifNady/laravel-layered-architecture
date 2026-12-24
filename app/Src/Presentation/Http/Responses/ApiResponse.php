<?php

namespace App\Src\Presentation\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ApiResponse
{
    public static function success(
        mixed $data = null,
        string $message = 'Success',
        int $status = 200
    ): JsonResponse {

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    public static function paginated(
        AnonymousResourceCollection $data,
        string $message
    ): JsonResponse {
        $resourceResponse = $data->response();
        $resourceData = $resourceResponse->getData(true);

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $resourceData['data'],
            'pagination' => [
                'links' => $resourceData['links'],
                'meta' => $resourceData['meta'],
            ],
        ], $resourceResponse->getStatusCode());
    }

    public static function error(
        string $message,
        mixed $errors = null,
        int $status = 400
    ): JsonResponse {

        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $status);
    }
}
