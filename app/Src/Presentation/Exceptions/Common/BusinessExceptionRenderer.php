<?php

namespace App\Src\Presentation\Exceptions\Common;

use App\Src\Business\Exceptions\Base\AuthenticationFailedException;
use App\Src\Business\Exceptions\Base\BusinessException;
use App\Src\Business\Exceptions\Base\BusinessRuleViolationException;
use App\Src\Business\Exceptions\Base\InvalidStateTransitionException;
use App\Src\Business\Exceptions\Base\ResourceNotFoundException;
use App\Src\Presentation\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class BusinessExceptionRenderer
{
    public function render(BusinessException $exception): JsonResponse
    {
        return ApiResponse::error(
            message: $exception->getMessage(),
            status: $this->resolveStatusCode($exception)
        );
    }

    private function resolveStatusCode(BusinessException $exception): int
    {
        return match (true) {
            $exception instanceof AuthenticationFailedException => 401,
            $exception instanceof ResourceNotFoundException => 404,
            $exception instanceof InvalidStateTransitionException => 409,
            $exception instanceof BusinessRuleViolationException => 422,
            default => 400,
        };
    }
}
