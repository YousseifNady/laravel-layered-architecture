<?php

use App\Src\Business\Exceptions\Base\BusinessException;
use App\Src\Presentation\Exceptions\Common\BusinessExceptionRenderer;
use App\Src\Presentation\Http\Responses\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        __DIR__.'/../app/Src/Presentation/Console',
    ])
    ->withEvents(discover: [
        __DIR__.'/../app/Src/Business/Listeners',
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiResponse::error(
                message: 'Unauthenticated.',
                status: 401
            );
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiResponse::error(
                message: $e->getMessage() ?: 'This action is unauthorized.',
                status: $e->hasStatus() ? $e->status() : 403
            );
        });

        $exceptions->render(
            function (ValidationException $e, Request $request) {
                if (! $request->is('api/*') && ! $request->expectsJson()) {
                    return null;
                }

                return ApiResponse::error(
                    message: $e->getMessage(),
                    errors: $e->errors(),
                    status: $e->status
                );
            }
        );

        $exceptions->render(
            fn (BusinessException $e) => app(BusinessExceptionRenderer::class)->render($e)
        );
    })->create();
