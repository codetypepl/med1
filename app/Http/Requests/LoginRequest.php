<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'login' => [
                'required',
                'string',
                'min:2',
                'max:100',
                'regex:/^[a-zA-ZĄąĆćĘęŁłŃńÓóŚśŻżŹź0-9]+$/u',
            ],
            'password' => [
                'required',
                'string',
                'date_format:Y-m-d',
                'before:today',
                'after:1900-01-01',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'login.required' => 'Login is required.',
            'login.string' => 'Login must be a text value.',
            'login.min' => 'Login must be at least 2 characters long.',
            'login.max' => 'Login cannot exceed 100 characters.',
            'login.regex' => 'Login must contain only letters and numbers (Polish characters allowed).',
            
            'password.required' => 'Password is required.',
            'password.string' => 'Password must be a text value.',
            'password.date_format' => 'Birth date must be a valid date (e.g., 12.12.2002 or 2002-12-12).',
            'password.before' => 'Birth date cannot be in the future.',
            'password.after' => 'Birth date must be after 1900-01-01.',
        ];
    }

    public function attributes(): array
    {
        return [
            'login' => 'login (first name + last name)',
            'password' => 'password (birth date)',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors()->toArray();

        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $errors,
                'error_code' => 'VALIDATION_ERROR',
                'timestamp' => now()->toISOString(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY)
        );
    }

    protected function prepareForValidation(): void
    {
        $login = trim($this->input('login', ''));
        
        $password = trim($this->input('password', ''));
        
        if (preg_match('/^(\d{1,2})[.\/-](\d{1,2})[.\/-](\d{4})$/', $password, $matches)) {
            $day = str_pad($matches[1], 2, '0', STR_PAD_LEFT);
            $month = str_pad($matches[2], 2, '0', STR_PAD_LEFT);
            $year = $matches[3];
            $password = "$year-$month-$day";
        }
        
        $this->merge([
            'login' => $login,
            'password' => $password,
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $login = $this->input('login', '');
            $password = $this->input('password', '');

            if (!empty($login) && strlen($login) < 4) {
                $validator->errors()->add(
                    'login',
                    'Login appears too short for a first name + last name combination.'
                );
            }

            if (!empty($password) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $password)) {
                try {
                    $birthDate = new \DateTime($password);
                    $now = new \DateTime();
                    $age = $now->diff($birthDate)->y;

                    if ($age > 120) {
                        $validator->errors()->add(
                            'password',
                            'Birth date appears to be too old (over 120 years).'
                        );
                    }

                    if ($age < 0) {
                        $validator->errors()->add(
                            'password',
                            'Birth date cannot be in the future.'
                        );
                    }
                } catch (\Exception $e) {
                }
            }

            $suspiciousPatterns = [
                'admin', 'test', 'root', 'guest', 'demo', '123456', 'password',
                'null', 'undefined', '<script', 'javascript:', 'vbscript:'
            ];

            foreach ($suspiciousPatterns as $pattern) {
                if (stripos($login, $pattern) !== false || stripos($password, $pattern) !== false) {
                    $validator->errors()->add(
                        'login',
                        'Invalid login credentials provided.'
                    );
                    break;
                }
            }
        });
    }

    public function getCredentials(): array
    {
        $validated = $this->validated();
        
        return [
            'login' => $validated['login'],
            'password' => $validated['password'],
        ];
    }
}