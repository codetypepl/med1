<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\AuthenticationService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class JwtMiddleware
{
    private AuthenticationService $authService;

    public function __construct(AuthenticationService $authService)
    {
        $this->authService = $authService;
    }

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $token = $this->extractToken($request);
            
            if (!$token) {
                return $this->unauthorizedResponse('Authentication token not provided');
            }

            $validation = $this->authService->validateToken($token);
            
            if (!$validation['success']) {
                $this->logAuthenticationFailure($request, $validation['error'] ?? 'Token validation failed');
                
                return $this->unauthorizedResponse($validation['error'] ?? 'Invalid authentication token');
            }

            $request->attributes->add([
                'authenticated_patient' => $validation['patient'],
                'jwt_token' => $token,
            ]);

            $this->logAuthenticationSuccess($request, $validation['patient']);
            return $next($request);

        } catch (\Exception $e) {
            Log::error('JWT middleware error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'ip' => $request->ip(),
                'url' => $request->fullUrl(),
            ]);

            return $this->errorResponse(
                'Authentication system temporarily unavailable',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    private function extractToken(Request $request): ?string
    {
        $authHeader = $request->header('Authorization');
        
        if ($authHeader && str_starts_with($authHeader, 'Bearer ')) {
            $token = substr($authHeader, 7);
            
            if (!empty(trim($token))) {
                return trim($token);
            }
        }

        $queryToken = $request->query('token');
        
        if ($queryToken && !empty(trim($queryToken))) {
            return trim($queryToken);
        }

        return null;
    }

    private function logAuthenticationSuccess(Request $request, $patient): void
    {
        Log::channel('security')->info('API authentication successful', [
            'patient_id' => $patient->id,
            'patient_login' => $patient->login,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'endpoint' => $request->getPathInfo(),
            'method' => $request->getMethod(),
            'timestamp' => now()->toISOString(),
        ]);
    }

    private function logAuthenticationFailure(Request $request, string $reason): void
    {
        Log::channel('security')->warning('API authentication failed', [
            'reason' => $reason,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'endpoint' => $request->getPathInfo(),
            'method' => $request->getMethod(),
            'timestamp' => now()->toISOString(),
            'has_auth_header' => $request->hasHeader('Authorization'),
            'auth_header_preview' => $request->hasHeader('Authorization') 
                ? substr($request->header('Authorization'), 0, 20) . '...'
                : null,
        ]);
    }

    private function unauthorizedResponse(string $message = 'Unauthorized'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'error_code' => 'UNAUTHORIZED',
            'timestamp' => now()->toISOString(),
        ], Response::HTTP_UNAUTHORIZED);
    }

    private function errorResponse(string $message, int $statusCode = Response::HTTP_INTERNAL_SERVER_ERROR): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'error_code' => 'SYSTEM_ERROR',
            'timestamp' => now()->toISOString(),
        ], $statusCode);
    }
}