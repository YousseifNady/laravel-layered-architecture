<?php

namespace App\Presentation\Exceptions\Common;

use App\Src\Presentation\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ValidationExceptionRenderer
{
    public function render(
        ValidationException $exception,
        Request $request
    ) {
        return ApiResponse::error(
            message: 'Validation failed',
            errors: $exception->errors(),
            status: 422
        );
    }
}
