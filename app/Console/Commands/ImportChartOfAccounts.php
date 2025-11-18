<?php

namespace App\Console\Commands;

use App\Imports\AccountsImport;
use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;

class ImportChartOfAccounts extends Command
{
    protected $signature = 'accounts:import {file : Path to the Excel file}';
    protected $description = 'Import Chart of Accounts from Excel file';

    public function handle(): int
    {
        $filePath = $this->argument('file');

        if (!file_exists($filePath)) {
            $this->error("File not found: {$filePath}");
            return self::FAILURE;
        }

        $this->info("Importing Chart of Accounts from: {$filePath}");
        $this->newLine();

        try {
            $import = new AccountsImport();
            Excel::import($import, $filePath);

            $result = $import->getResult();

            if ($result['success']) {
                $this->info("✓ Import completed successfully!");
                $this->info("  - Imported: {$result['imported']}");
                $this->info("  - Updated: {$result['updated']}");

                if (!empty($result['errors'])) {
                    $this->newLine();
                    $this->warn("Warnings:");
                    foreach ($result['errors'] as $error) {
                        $this->line("  - {$error}");
                    }
                }

                return self::SUCCESS;
            } else {
                $this->error("✗ Import failed!");
                $this->error("  Error: {$result['message']}");

                if (!empty($result['errors'])) {
                    $this->newLine();
                    $this->error("Errors:");
                    foreach ($result['errors'] as $error) {
                        $this->line("  - {$error}");
                    }
                }

                return self::FAILURE;
            }
        } catch (\Exception $e) {
            $this->error("✗ Import failed with exception!");
            $this->error("  {$e->getMessage()}");
            $this->newLine();
            $this->error("Stack trace:");
            $this->line($e->getTraceAsString());

            return self::FAILURE;
        }
    }
}
