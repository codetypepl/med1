<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use App\Models\Patient;
use App\Models\TestResult;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Carbon;
use League\Csv\Exception as CsvException;
use League\Csv\Reader;
use Psr\Log\LoggerInterface;

class CsvImportService
{
    private LoggerInterface $logger;

    private DatabaseManager $db;

    private int $batchSize;

    private int $maxFileSize;

    private const EXPECTED_HEADERS = [
        'patientId',
        'patientName',
        'patientSurname',
        'patientSex',
        'patientBirthDate',
        'orderId',
        'testName',
        'testValue',
        'testReference'
    ];

    private const VALID_SEX_VALUES = ['m', 'f', 'other'];

    public function __construct(
        LoggerInterface $logger,
        DatabaseManager $db,
        int $batchSize = 1000,
        int $maxFileSize = 52428800
    ) {
        $this->logger = $logger;
        $this->db = $db;
        $this->batchSize = $batchSize;
        $this->maxFileSize = $maxFileSize;
    }

    public function importFromCsv(string $filePath): array
    {
        $startTime = microtime(true);
        $this->logger->info('Starting CSV import', ['file' => $filePath]);

        $this->validateFile($filePath);

        $results = [
            'success' => 0,
            'failed' => 0,
            'duplicates' => 0,
            'errors' => [],
        ];

        try {
            $csv = Reader::createFromPath($filePath, 'r');
            $csv->setDelimiter(';');
            $csv->setHeaderOffset(0);

            $this->validateCsvHeaders($csv->getHeader());

            $batch = [];
            $rowNumber = 2;

            foreach ($csv->getRecords() as $record) {
                $batch[] = ['row' => $rowNumber, 'data' => $record];
                
                if (count($batch) >= $this->batchSize) {
                    $batchResults = $this->processBatch($batch);
                    $this->mergeBatchResults($results, $batchResults);
                    $batch = [];
                }
                
                $rowNumber++;
            }

            if (!empty($batch)) {
                $batchResults = $this->processBatch($batch);
                $this->mergeBatchResults($results, $batchResults);
            }

            $duration = round(microtime(true) - $startTime, 2);
            $this->logger->info('CSV import completed', [
                'file' => $filePath,
                'duration_seconds' => $duration,
                'results' => $results,
            ]);
        } catch (CsvException $e) {
            $this->logger->error('CSV parsing error', [
                'file' => $filePath,
                'error' => $e->getMessage(),
            ]);
            throw new \RuntimeException('CSV parsing failed: ' . $e->getMessage(), 0, $e);
        } catch (\Exception $e) {
            $this->logger->error('CSV import failed', [
                'file' => $filePath,
                'error' => $e->getMessage(),
            ]);
            throw new \RuntimeException('Import operation failed: ' . $e->getMessage(), 0, $e);
        }

        return $results;
    }

    private function validateFile(string $filePath): void
    {
        if (!file_exists($filePath)) {
            throw new \InvalidArgumentException("File does not exist: {$filePath}");
        }

        if (!is_readable($filePath)) {
            throw new \InvalidArgumentException("File is not readable: {$filePath}");
        }

        $fileSize = filesize($filePath);
        if ($fileSize === false) {
            throw new \InvalidArgumentException("Cannot determine file size: {$filePath}");
        }

        if ($fileSize > $this->maxFileSize) {
            throw new \InvalidArgumentException(
                "File size ({$fileSize} bytes) exceeds maximum allowed size ({$this->maxFileSize} bytes)"
            );
        }

        if ($fileSize === 0) {
            throw new \InvalidArgumentException("File is empty: {$filePath}");
        }
    }

    private function validateCsvHeaders(array $headers): void
    {
        $normalizedHeaders = array_map('trim', $headers);
        $normalizedExpected = self::EXPECTED_HEADERS;

        if (count($normalizedHeaders) !== count($normalizedExpected)) {
            throw new \InvalidArgumentException(
                'CSV header count mismatch. Expected ' . count($normalizedExpected) . 
                ' columns, found ' . count($normalizedHeaders)
            );
        }

        $missingHeaders = array_diff($normalizedExpected, $normalizedHeaders);
        if (!empty($missingHeaders)) {
            throw new \InvalidArgumentException(
                'Missing required CSV headers: ' . implode(', ', $missingHeaders)
            );
        }
    }

    private function processBatch(array $batch): array
    {
        $results = [
            'success' => 0,
            'failed' => 0,
            'duplicates' => 0,
            'errors' => [],
        ];

        $this->db->beginTransaction();

        try {
            foreach ($batch as $item) {
                $rowNumber = $item['row'];
                $record = $item['data'];

                try {
                    $processed = $this->processRecord($record);
                    
                    if ($processed === 'duplicate') {
                        $results['duplicates']++;
                    } else {
                        $results['success']++;
                    }

                } catch (\Exception $e) {
                    $results['failed']++;
                    $results['errors'][] = [
                        'row' => $rowNumber,
                        'message' => $e->getMessage(),
                    ];

                    $this->logger->warning('Failed to process CSV row', [
                        'row' => $rowNumber,
                        'error' => $e->getMessage(),
                        'data' => $record,
                    ]);
                }
            }

            $this->db->commit();

        } catch (\Exception $e) {
            $this->db->rollBack();
            $this->logger->error('Batch processing failed, transaction rolled back', [
                'error' => $e->getMessage(),
                'batch_size' => count($batch),
            ]);
            throw $e;
        }

        return $results;
    }

    private function processRecord(array $record): string
    {
        $patientData = $this->validatePatientData($record);
        $orderData = $this->validateOrderData($record);
        $testData = $this->validateTestData($record);

        $patient = Patient::where('patient_id', $patientData['patient_id'])->first();
        
        if (!$patient) {
            $patient = Patient::create($patientData);
        } else {
            $hasChanges = false;
            $oldValues = $patient->toArray();
            
            foreach (['name', 'surname', 'sex', 'birth_date'] as $field) {
                if ($patient->$field !== $patientData[$field]) {
                    $patient->$field = $patientData[$field];
                    $hasChanges = true;
                }
            }
            
            if ($hasChanges) {
                $patient->save();
            }
        }

        $order = Order::findOrCreateForPatient($patient->id, $orderData['order_id']);

        $existingResult = TestResult::where('order_id', $order->id)
                                   ->where('test_name', $testData['test_name'])
                                   ->first();

        if ($existingResult) {
            return 'duplicate';
        }

        TestResult::createForOrder(
            $order->id,
            $testData['test_name'],
            $testData['test_value'],
            $testData['test_reference']
        );

        return 'success';
    }

    private function validatePatientData(array $record): array
    {
        $patientId = trim($record['patientId'] ?? '');
        $name = trim($record['patientName'] ?? '');
        $surname = trim($record['patientSurname'] ?? '');
        $sexRaw = trim(strtolower($record['patientSex'] ?? ''));
        
        $sex = match($sexRaw) {
            'male' => 'm',
            'female' => 'f',
            default => $sexRaw
        };
        $birthDateStr = trim($record['patientBirthDate'] ?? '');

        if (empty($patientId)) {
            throw new \InvalidArgumentException('Patient ID cannot be empty');
        }

        if (empty($name)) {
            throw new \InvalidArgumentException('Patient name cannot be empty');
        }

        if (empty($surname)) {
            throw new \InvalidArgumentException('Patient surname cannot be empty');
        }

        if (!in_array($sex, self::VALID_SEX_VALUES, true)) {
            throw new \InvalidArgumentException(
                "Invalid patient sex '{$sexRaw}'. Must be one of: male, female, other"
            );
        }

        try {
            $birthDate = Carbon::createFromFormat('Y-m-d', $birthDateStr);
            if (!$birthDate) {
                throw new \Exception('Invalid date format');
            }
        } catch (\Exception $e) {
            throw new \InvalidArgumentException(
                "Invalid birth date format '{$birthDateStr}'. Expected YYYY-MM-DD format"
            );
        }

        return [
            'patient_id' => $patientId,
            'name' => $name,
            'surname' => $surname,
            'sex' => $sex,
            'birth_date' => $birthDate,
        ];
    }

    private function validateOrderData(array $record): array
    {
        $orderId = trim($record['orderId'] ?? '');

        if (empty($orderId)) {
            throw new \InvalidArgumentException('Order ID cannot be empty');
        }

        return [
            'order_id' => $orderId,
        ];
    }

    private function validateTestData(array $record): array
    {
        $testName = trim($record['testName'] ?? '');
        $testValue = trim($record['testValue'] ?? '');
        $testReference = trim($record['testReference'] ?? '');

        if (empty($testName)) {
            throw new \InvalidArgumentException('Test name cannot be empty');
        }

        if (empty($testValue)) {
            throw new \InvalidArgumentException('Test value cannot be empty');
        }

        return [
            'test_name' => $testName,
            'test_value' => $testValue,
            'test_reference' => $testReference ?: null,
        ];
    }

    private function mergeBatchResults(array &$mainResults, array $batchResults): void
    {
        $mainResults['success'] += $batchResults['success'];
        $mainResults['failed'] += $batchResults['failed'];
        $mainResults['duplicates'] += $batchResults['duplicates'];
        $mainResults['errors'] = array_merge($mainResults['errors'], $batchResults['errors']);
    }
}