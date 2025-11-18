<?php

namespace App\Console\Commands;

use App\Imports\JournalEntriesImport;
use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;

class ImportJournalEntries extends Command
{
    protected $signature = 'journal-entries:import {file : Path to the Excel file} {--skip-duplicates : Skip duplicate transactions} {--allow-unbalanced : Allow unbalanced entries (not recommended)}';
    protected $description = 'Import Journal Entries from Excel file';

    public function handle(): int
    {
        $filePath = $this->argument('file');

        if (!file_exists($filePath)) {
            $this->error("File not found: {$filePath}");
            return self::FAILURE;
        }

        $skipDuplicates = $this->option('skip-duplicates');
        $rejectUnbalanced = !$this->option('allow-unbalanced');

        if (!$rejectUnbalanced) {
            $this->warn("⚠ Warning: Unbalanced entries will be allowed. This is not recommended for accounting integrity.");
        }

        $this->info("Importing Journal Entries from: {$filePath}");
        $this->newLine();

        try {
            $import = new JournalEntriesImport($skipDuplicates, $rejectUnbalanced);
            Excel::import($import, $filePath);

            $result = $import->getResult();

            if ($result['success']) {
                $this->info("✓ Import completed successfully!");
                $this->info("  - Imported: {$result['imported']}");
                if ($result['skipped'] > 0) {
                    $this->info("  - Skipped: {$result['skipped']}");
                }
                if (!empty($result['batch_number'])) {
                    $this->info("  - Batch Number: {$result['batch_number']}");
                }

                if (!empty($result['warnings'])) {
                    $this->newLine();
                    $this->warn("Warnings (" . count($result['warnings']) . "):");
                    foreach (array_slice($result['warnings'], 0, 10) as $warning) {
                        $this->line("  - {$warning}");
                    }
                    if (count($result['warnings']) > 10) {
                        $this->line("  ... and " . (count($result['warnings']) - 10) . " more warnings");
                    }
                }

                if (!empty($result['errors'])) {
                    $this->newLine();
                    $this->error("Errors (" . count($result['errors']) . "):");
                    foreach (array_slice($result['errors'], 0, 10) as $error) {
                        $this->line("  - {$error}");
                    }
                    if (count($result['errors']) > 10) {
                        $this->line("  ... and " . (count($result['errors']) - 10) . " more errors");
                    }
                }

                return self::SUCCESS;
            } else {
                $this->error("✗ Import failed!");
                $this->error("  Error: {$result['message']}");

                if (!empty($result['errors'])) {
                    $this->newLine();
                    $this->error("Errors:");
                    foreach (array_slice($result['errors'], 0, 10) as $error) {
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
