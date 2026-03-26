<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Services\OpeningBalanceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class CreateOpeningBalance extends Command
{
    protected $signature = 'accounting:create-opening-balance 
                            {--file= : Path to JSON file with opening balances}
                            {--date=2024-12-31 : Posting date for opening balance entry}
                            {--validate-only : Only validate, do not create}';

    protected $description = 'Create opening balance journal entry for accounts';

    public function handle(): int
    {
        $service = new OpeningBalanceService();
        $postingDate = $this->option('date');
        $validateOnly = $this->option('validate-only');

        $this->info("Opening Balance Setup");
        $this->newLine();

        $existing = $service->getExistingOpeningBalance($postingDate);
        if ($existing) {
            $this->warn("⚠ Opening balance entry already exists for {$postingDate}:");
            $this->line("  Transaction: {$existing->tx_num}");
            $this->line("  Created: {$existing->created_at}");
            $this->line("  Total Debit: " . number_format($existing->total_debit, 2));
            $this->line("  Total Credit: " . number_format($existing->total_credit, 2));
            $this->newLine();

            if (!$this->confirm('Do you want to proceed anyway?', false)) {
                $this->info('Cancelled.');
                return self::SUCCESS;
            }
        }

        $balances = $this->getBalances();

        if (empty($balances)) {
            $this->error('No balances provided.');
            return self::FAILURE;
        }

        $this->info("Validating opening balances...");
        $validation = $service->validateOpeningBalance($balances);

        $this->newLine();
        $this->line("Validation Results:");
        $this->line("  Total Debit: " . number_format($validation['total_debit'], 2));
        $this->line("  Total Credit: " . number_format($validation['total_credit'], 2));
        $this->line("  Difference: " . number_format($validation['difference'], 2));

        if (!empty($validation['warnings'])) {
            $this->newLine();
            $this->warn("Warnings:");
            foreach ($validation['warnings'] as $warning) {
                $this->line("  - {$warning}");
            }
        }

        if (!$validation['is_valid']) {
            $this->newLine();
            $this->error("Validation failed:");
            foreach ($validation['errors'] as $error) {
                $this->line("  - {$error}");
            }
            return self::FAILURE;
        }

        $this->newLine();
        $this->info("✓ Validation passed!");

        if ($validateOnly) {
            $this->info("Validation-only mode: No entry created.");
            return self::SUCCESS;
        }

        if (!$this->confirm("Create opening balance entry with posting date {$postingDate}?", true)) {
            $this->info('Cancelled.');
            return self::SUCCESS;
        }

        $this->newLine();
        $this->info("Creating opening balance entry...");

        $result = $service->createOpeningBalanceEntry(
            $balances,
            $postingDate,
            $this->getUserId()
        );

        if ($result['success']) {
            $this->newLine();
            $this->info("✓ Opening balance entry created successfully!");
            $this->line("  Transaction: {$result['tx_num']}");
            $this->line("  Journal Entry ID: {$result['journal_entry_id']}");
            $this->line("  Total Debit: " . number_format($result['total_debit'], 2));
            $this->line("  Total Credit: " . number_format($result['total_credit'], 2));
            $this->line("  Lines: {$result['line_count']}");
            return self::SUCCESS;
        } else {
            $this->newLine();
            $this->error("✗ Failed to create opening balance entry:");
            $this->error("  {$result['message']}");
            return self::FAILURE;
        }
    }

    protected function getBalances(): array
    {
        $file = $this->option('file');

        if ($file) {
            if (!File::exists($file)) {
                $this->error("File not found: {$file}");
                return [];
            }

            $content = File::get($file);
            $balances = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->error("Invalid JSON file: " . json_last_error_msg());
                return [];
            }

            return $balances;
        }

        return $this->getBalancesInteractively();
    }

    protected function getBalancesInteractively(): array
    {
        $this->info("Enter opening balances (press Enter with empty account code to finish):");
        $this->newLine();

        $balances = [];
        $lineNumber = 1;

        while (true) {
            $this->line("Entry #{$lineNumber}:");
            $accountCode = $this->ask('Account Code (or press Enter to finish)');

            if (empty($accountCode)) {
                break;
            }

            $account = Account::where('code', $accountCode)->first();
            if (!$account) {
                $this->warn("  Account '{$accountCode}' not found. Skipping...");
                continue;
            }

            $this->line("  Account: {$account->name} ({$account->account_type})");

            $amount = (float) $this->ask('Amount', 0);
            if ($amount == 0) {
                $this->warn("  Zero amount. Skipping...");
                continue;
            }

            $description = $this->ask('Description', "Opening Balance - {$accountCode}");

            $balances[] = [
                'account_code' => $accountCode,
                'amount' => $amount,
                'description' => $description,
            ];

            $lineNumber++;
            $this->newLine();
        }

        return $balances;
    }

    protected function getUserId(): int
    {
        $user = auth()->user();
        if ($user) {
            return $user->id;
        }

        $defaultUser = \App\Models\User::first();
        if ($defaultUser) {
            return $defaultUser->id;
        }

        return 1;
    }
}
