<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Patient;
use Illuminate\Http\Request;
use Psr\Log\LoggerInterface;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthenticationService
{
    private LoggerInterface $logger;


    private const TOKEN_TTL_MINUTES = 60;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function authenticate(string $login, string $password, Request $request): array
    {
        $ipAddress = $request->ip();
        $userAgent = $request->userAgent();
        $sessionId = $request->hasSession() ? $request->session()->getId() : 'api-session-' . uniqid();


        try {            $this->validateCredentialFormat($login, $password);

            $patient = Patient::findByCredentials($login, $password);

            if (!$patient) {
                $this->logger->info('Authentication failed - invalid credentials', [
                    'login' => $login,
                    'ip' => $ipAddress,
                    'user_agent' => $userAgent,
                ]);

                return [
                    'success' => false,
                    'error' => 'Invalid credentials provided.',
                ];
            }

            $token = $this->generateJwtToken($patient);

            if (!$token) {
                $this->logger->error('JWT token generation failed', [
                    'patient_id' => $patient->id,
                    'login' => $login,
                ]);

                throw new \RuntimeException('Failed to generate authentication token');
            }

            $this->logger->info('Authentication successful', [
                'patient_id' => $patient->id,
                'login' => $login,
                'ip' => $ipAddress,
            ]);

            return [
                'success' => true,
                'token' => $token,
                'patient' => [
                    'id' => $patient->id,
                    'name' => $patient->name,
                    'surname' => $patient->surname,
                    'login' => $patient->login,
                ],
            ];

        } catch (\InvalidArgumentException $e) {
            $this->logger->info('Authentication failed - invalid format', [
                'login' => $login,
                'error' => $e->getMessage(),
                'ip' => $ipAddress,
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];

        } catch (\Exception $e) {
            $this->logger->error('Authentication system error', [
                'login' => $login,
                'error' => $e->getMessage(),
                'ip' => $ipAddress,
            ]);            return [
                'success' => false,
                'error' => 'Authentication system temporarily unavailable.',
            ];
        }
    }

    public function validateToken(string $token): array
    {
        try {
            JWTAuth::setToken($token);
            $patient = JWTAuth::authenticate();

            if (!$patient instanceof Patient) {
                $this->logger->warning('Invalid token - patient not found', [
                    'token_payload' => JWTAuth::getPayload()->toArray(),
                ]);

                return [
                    'success' => false,
                    'error' => 'Invalid authentication token.',
                ];
            }            return [
                'success' => true,
                'patient' => $patient,
            ];

        } catch (JWTException $e) {
            $this->logger->info('Token validation failed', [
                'error' => $e->getMessage(),
                'token' => substr($token, 0, 20) . '...',
            ]);            return [
                'success' => false,
                'error' => 'Invalid or expired authentication token.',
            ];
        }
    }



    private function validateCredentialFormat(string $login, string $password): void
    {
        if (empty(trim($login))) {
            throw new \InvalidArgumentException('Login cannot be empty');
        }

        if (!preg_match('/^[a-zA-ZĄąĆćĘęŁłŃńÓóŚśŻżŹź0-9]+$/u', $login)) {
            throw new \InvalidArgumentException('Login must contain only letters and numbers');
        }

        if (strlen($login) > 100) {
            throw new \InvalidArgumentException('Login too long (maximum 100 characters)');
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $password)) {
            throw new \InvalidArgumentException('Password must be in YYYY-MM-DD format');
        }

        try {
            $date = \DateTime::createFromFormat('Y-m-d', $password);
            $now = new \DateTime();
            $minDate = new \DateTime('1900-01-01');

            if (!$date || $date > $now || $date < $minDate) {
                throw new \InvalidArgumentException('Invalid birth date provided');
            }
        } catch (\Exception $e) {
            throw new \InvalidArgumentException('Invalid birth date format');
        }
    }

    private function generateJwtToken(Patient $patient): ?string
    {
        try {
            $ttl = config('jwt.ttl', self::TOKEN_TTL_MINUTES);
            
            $token = JWTAuth::fromUser($patient, [
                'patient_id' => $patient->patient_id,
                'name' => $patient->name,
                'surname' => $patient->surname,
                'login' => $patient->login,
                'iat' => time(),
                'exp' => time() + ($ttl * 60),
            ]);

            return $token;

        } catch (JWTException $e) {
            $this->logger->error('JWT token generation failed', [
                'patient_id' => $patient->id,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

}