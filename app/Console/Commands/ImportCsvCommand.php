<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\CsvImportService;
use Illuminate\Console\Command;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Log;
use Psr\Log\LoggerInterface;

class ImportCsvCommand extends Command
{
    protected $signature = 'import:csv 
                          {file : Path to the CSV file to import}';

    protected $description = 'Import patient medical test results from a CSV file';

    private CsvImportService $csvImportService;

    private LoggerInterface $logger;

    public function __construct(DatabaseManager $db)
    {
        parent::__construct();
        $this->logger = Log::channel('csv_import');
    }

    public function handle(): int
    {
        $filePath = $this->argument('file');

        if (empty($filePath)) {
            $this->error('File path cannot be empty');
            return 1;
        }

        if (!str_starts_with($filePath, '/')) {
            $filePath = getcwd() . '/' . $filePath;
        }

        $this->info('Medical Results CSV Import Tool');
        $this->line('================================');
        $this->info("File: {$filePath}");
        $this->newLine();

        try {
            $this->csvImportService = new CsvImportService(
                $this->logger,
                app(DatabaseManager::class)
            );

            $results = $this->performImport($filePath);
            
            $this->displayResults($results);
            
            return 0;

        } catch (\InvalidArgumentException $e) {
            $this->error("Validation Error: {$e->getMessage()}");
            $this->logger->error('CSV import validation failed', [
                'file' => $filePath,
                'error' => $e->getMessage(),
            ]);
            return 1;

        } catch (\RuntimeException $e) {
            $this->error("Import Error: {$e->getMessage()}");
            $this->logger->error('CSV import failed', [
                'file' => $filePath,
                'error' => $e->getMessage(),
            ]);
            return 1;

        } catch (\Exception $e) {
            $this->error("Unexpected Error: {$e->getMessage()}");
            $this->logger->critical('CSV import crashed', [
                'file' => $filePath,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return 1;
        }
    }

    private function performImport(string $filePath): array
    {
        $this->line('Processing CSV records...');
        
        return $this->csvImportService->importFromCsv($filePath);
    }

    private function displayResults(array $results): void
    {
        $this->newLine();
        $this->info('Import Results');
        $this->line('==============');
        
        $totalRecords = $results['success'] + $results['failed'] + $results['duplicates'];
        
        $this->info("Total Records: " . number_format($totalRecords));
        $this->info("Successfully Imported: " . number_format($results['success']));
        $this->info("Duplicates Skipped: " . number_format($results['duplicates']));
        $this->info("Failed Records: " . number_format($results['failed']));

        if (!empty($results['errors'])) {
            $this->newLine();
            $this->error('Errors Encountered:');
            foreach (array_slice($results['errors'], 0, 5) as $error) {
                $this->line("Row {$error['row']}: {$error['message']}");
            }
            
            if (count($results['errors']) > 5) {
                $remaining = count($results['errors']) - 5;
                $this->warn("... and {$remaining} more errors.");
            }
        }

        if ($results['failed'] === 0) {
            $this->newLine();
            $this->info('Import completed successfully!');
        } elseif ($results['success'] > 0) {
            $this->newLine();
            $this->warn('Import completed with some errors.');
        } else {
            $this->newLine();
            $this->error('Import failed completely.');
        }
    }

}