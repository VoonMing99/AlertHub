<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\AuthenticationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'org' => \App\Http\Middleware\ResolveOrganization::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
 /*
        |--------------------------------------------------------------------------
        | Validation Errors (422)
        |--------------------------------------------------------------------------
        */
        $exceptions->render(function (ValidationException $e, Request $request) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $e->errors(),
                'code' => 'VALIDATION_ERROR',
            ], 422);
        });

        /*
        |--------------------------------------------------------------------------
        | Unauthenticated (401)
        |--------------------------------------------------------------------------
        */
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            return response()->json([
                'message' => 'Unauthenticated.',
                'code' => 'UNAUTHENTICATED',
            ], 401);
        });

        /*
        |--------------------------------------------------------------------------
        | Forbidden (403)
        |--------------------------------------------------------------------------
        */
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            return response()->json([
                'message' => 'This action is forbidden.',
                'code' => 'FORBIDDEN',
            ], 403);
        });

        /*
        |--------------------------------------------------------------------------
        | Not Found (404) - invalid URL / route / model
        |--------------------------------------------------------------------------
        */
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            return response()->json([
                'message' => 'Resource not found.',
                'code' => 'NOT_FOUND',
            ], 404);
        });

        /*
        |--------------------------------------------------------------------------
        | Method Not Allowed (405)
        |--------------------------------------------------------------------------
        */
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            return response()->json([
                'message' => 'HTTP method not allowed for this endpoint.',
                'code' => 'METHOD_NOT_ALLOWED',
            ], 405);
        });

        /*
        |--------------------------------------------------------------------------
        | Fallback (500 - unexpected errors)
        |--------------------------------------------------------------------------
        */
        $exceptions->render(function (Throwable $e, Request $request) {

            if (! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'message' => 'Server Error.',
                'code' => 'SERVER_ERROR',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        });
    })->create();
