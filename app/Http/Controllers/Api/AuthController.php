<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Services\AuthenticationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    private AuthenticationService $authService;

    public function __construct(AuthenticationService $authService)
    {
        $this->authService = $authService;
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->getCredentials();
        $login = $credentials['login'];
        $password = $credentials['password'];

        Log::channel('security')->info('Patient login attempt', [
            'login' => $login,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'timestamp' => now()->toISOString(),
        ]);

        $result = $this->authService->authenticate($login, $password, $request);

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['error'],
                'error_code' => 'AUTHENTICATION_FAILED',
                'timestamp' => now()->toISOString(),
            ], Response::HTTP_UNAUTHORIZED);
        }

        return response()->json([
            'success' => true,
            'message' => 'Authentication successful',
            'token' => $result['token'],
            'patient' => $result['patient'],
            'timestamp' => now()->toISOString(),
        ], Response::HTTP_OK);
    }

    public function logout(Request $request): JsonResponse
    {
        try {
            Log::channel('security')->info('Patient logout attempt', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()->toISOString(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Logout successful',
                'timestamp' => now()->toISOString(),
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this->handleException($e, $request);
        }
    }

    public function refresh(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => false,
                'message' => 'Token refresh not supported',
                'error_code' => 'NOT_SUPPORTED',
                'timestamp' => now()->toISOString(),
            ], Response::HTTP_NOT_IMPLEMENTED);
        } catch (\Exception $e) {
            return $this->handleException($e, $request);
        }
    }

    private function handleException(\Exception $e, Request $request): JsonResponse
    {
        Log::error('Login endpoint error', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Authentication system temporarily unavailable',
            'error_code' => 'SYSTEM_ERROR',
            'timestamp' => now()->toISOString(),
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }

}