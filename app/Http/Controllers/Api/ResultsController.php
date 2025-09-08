<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class ResultsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $patient = $request->attributes->get('authenticated_patient');
            
            if (!$patient instanceof Patient) {
                Log::error('Results endpoint: No authenticated patient found', [
                    'request_attributes' => array_keys($request->attributes->all()),
                    'ip' => $request->ip(),
                ]);
                
                return $this->errorResponse(
                    'Authentication required',
                    Response::HTTP_UNAUTHORIZED
                );
            }

            $this->logDataAccess($patient, $request);
            $patientWithOrders = Patient::with([
                'orders' => function ($query) {
                    $query->orderBy('order_date', 'desc')
                          ->with(['testResults' => function ($testQuery) {
                              $testQuery->orderBy('performed_at', 'asc');
                          }]);
                }
            ])->find($patient->id);

            if (!$patientWithOrders) {
                Log::warning('Patient not found during results retrieval', [
                    'patient_id' => $patient->id,
                    'ip' => $request->ip(),
                ]);
                
                return $this->errorResponse(
                    'Patient data not found',
                    Response::HTTP_NOT_FOUND
                );
            }

            if ($patientWithOrders->orders->isEmpty()) {
                Log::info('No orders found for patient', [
                    'patient_id' => $patient->id,
                    'ip' => $request->ip(),
                ]);
                
                return $this->errorResponse(
                    'No test results found for this patient',
                    Response::HTTP_NOT_FOUND
                );
            }

            $responseData = $this->formatPatientResults($patientWithOrders);
            Log::info('Patient results retrieved successfully', [
                'patient_id' => $patient->id,
                'orders_count' => $patientWithOrders->orders->count(),
                'total_results' => $patientWithOrders->orders->sum(function ($order) {
                    return $order->testResults->count();
                }),
                'ip' => $request->ip(),
            ]);

            return response()->json($responseData, Response::HTTP_OK);

        } catch (\Exception $e) {
            Log::error('Results endpoint error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'patient_id' => $patient->id ?? null,
                'ip' => $request->ip(),
            ]);

            return $this->errorResponse(
                'Unable to retrieve test results at this time',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    private function formatPatientResults(Patient $patient): array
    {
        $patientData = [
            'id' => $patient->id,
            'name' => $patient->name,
            'surname' => $patient->surname,
            'sex' => $patient->sex,
            'birthDate' => $patient->formatted_birth_date,
        ];

        $ordersData = $patient->orders->map(function ($order) {
            return [
                'orderId' => $order->order_id,
                'results' => $order->testResults->map(function ($result) {
                    return [
                        'name' => $result->test_name,
                        'value' => $result->test_value,
                        'reference' => $result->test_reference ?? '',
                    ];
                })->toArray(),
            ];
        })->toArray();

        return [
            'patient' => $patientData,
            'orders' => $ordersData,
        ];
    }

    private function logDataAccess(Patient $patient, Request $request): void
    {
        Log::channel('security')->info('Patient medical data accessed', [
            'patient_id' => $patient->id,
            'patient_login' => $patient->login,
            'action' => 'view_results',
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'timestamp' => now()->toISOString(),
        ]);
    }

    private function errorResponse(
        string $message,
        int $statusCode = Response::HTTP_INTERNAL_SERVER_ERROR,
        ?string $errorCode = null
    ): JsonResponse {
        $response = [
            'success' => false,
            'message' => $message,
            'timestamp' => now()->toISOString(),
        ];

        if ($errorCode) {
            $response['error_code'] = $errorCode;
        }

        return response()->json($response, $statusCode);
    }

}