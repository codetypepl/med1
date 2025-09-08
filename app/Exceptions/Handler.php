<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
        });

        $this->renderable(function (Throwable $e, Request $request) {
            if ($request->expectsJson()) {
                return $this->handleApiException($e, $request);
            }
        });
    }

    private function handleApiException(Throwable $exception, Request $request): JsonResponse
    {
        $status = 500;
        $message = 'Internal server error';
        $errorCode = 'INTERNAL_ERROR';

        if ($exception instanceof AuthenticationException) {
            $status = 401;
            $message = 'Authentication required';
            $errorCode = 'UNAUTHENTICATED';
        } elseif ($exception instanceof ValidationException) {
            $status = 422;
            $message = 'Validation failed';
            $errorCode = 'VALIDATION_ERROR';
            
            return response()->json([
                'success' => false,
                'message' => $message,
                'error_code' => $errorCode,
                'errors' => $exception->errors(),
                'timestamp' => now()->toISOString(),
            ], $status);
        } elseif ($exception instanceof NotFoundHttpException) {
            $status = 404;
            $message = 'Resource not found';
            $errorCode = 'NOT_FOUND';
        } elseif (method_exists($exception, 'getStatusCode')) {
            $status = $exception->getStatusCode();
            $message = $exception->getMessage() ?: 'An error occurred';
        }

        if ($status >= 500) {
            logger()->error('API Exception', [
                'exception' => get_class($exception),
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'ip' => $request->ip(),
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $message,
            'error_code' => $errorCode,
            'timestamp' => now()->toISOString(),
        ], $status);
    }
}