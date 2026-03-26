<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\JournalEntryImportService;
use App\Services\SapJournalSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class SapJournalSyncCommand extends Command
{
    protected $signature = 'sap:journal-sync
                            {--range=today : Date window: today, yesterday, or custom}
                            {--start= : Start date (Y-m-d) when range=custom}
                            {--end= : End date (Y-m-d) when range=custom}
                            {--user= : Local user ID for created_by (required)}
                            {--no-skip-duplicates : Import all rows even if tx_num already exists}
                            {--no-reject-unbalanced : Import unbalanced entries with warnings}';

    protected $description = 'Fetch journal lines from SAP B1 and import into journal_entries (same pipeline as the SAP Sync UI).';

    public function __construct(protected SapJournalSyncService $sapService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        $userId = $this->option('user');
        if ($userId === null || $userId === '') {
            $this->error('The --user option is required (local user ID for import attribution).');

            return self::FAILURE;
        }

        if (!ctype_digit((string) $userId) || (int) $userId < 1) {
            $this->error('--user must be a positive integer.');

            return self::FAILURE;
        }

        $userId = (int) $userId;
        if (!User::query()->whereKey($userId)->exists()) {
            $this->error("User ID {$userId} does not exist.");

            return self::FAILURE;
        }

        $range = (string) $this->option('range');
        if (!in_array($range, ['today', 'yesterday', 'custom'], true)) {
            $this->error('--range must be one of: today, yesterday, custom.');

            return self::FAILURE;
        }

        $startOpt = $this->option('start');
        $endOpt = $this->option('end');
        if ($range === 'custom') {
            if (empty($startOpt) || empty($endOpt)) {
                $this->error('For --range=custom, both --start= and --end= are required (Y-m-d).');

                return self::FAILURE;
            }
        }

        $skipDuplicates = !$this->option('no-skip-duplicates');
        $rejectUnbalanced = !$this->option('no-reject-unbalanced');

        try {
            [$startDate, $endDate, $label] = $this->sapService->resolveDateRange(
                $range,
                is_string($startOpt) ? $startOpt : null,
                is_string($endOpt) ? $endOpt : null
            );
        } catch (Throwable $e) {
            Log::error('SAP journal sync: invalid date range', ['error' => $e->getMessage()]);
            $this->error('Invalid date range: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'SAP journal sync [%s] %s → %s (user %d)',
            $label,
            $startDate->toDateString(),
            $endDate->toDateString(),
            $userId
        ));

        try {
            $rows = $this->sapService->fetch($startDate, $endDate);
        } catch (Throwable $e) {
            Log::error('SAP journal sync fetch failed', ['error' => $e->getMessage()]);
            $this->error('Fetch failed: ' . $e->getMessage());

            return self::FAILURE;
        }

        if ($rows->isEmpty()) {
            $this->info('No journal lines returned from SAP for this range. Nothing to import.');

            return self::SUCCESS;
        }

        $summary = $this->sapService->summarize($rows);
        $importPayload = $this->sapService->rowsToImportCollection($rows);

        $importService = new JournalEntryImportService($userId, $rejectUnbalanced);
        $result = $importService->import($importPayload, $skipDuplicates);

        if (!($result['success'] ?? false)) {
            $this->error($result['message'] ?? 'Import failed.');
            foreach ($result['errors'] ?? [] as $err) {
                $this->line('  - ' . $err);
            }
            Log::warning('SAP journal sync import failed', ['result' => $result]);

            return self::FAILURE;
        }

        $imported = (int) ($result['imported'] ?? 0);
        $skipped = (int) ($result['skipped'] ?? 0);
        $batch = $result['batch_number'] ?? null;

        $this->info(sprintf(
            'Done. Imported %d transaction(s), skipped %d. Lines fetched: %d. Batch #%s.',
            $imported,
            $skipped,
            $summary['line_count'],
            $batch ?? 'n/a'
        ));

        if (!empty($result['warnings'])) {
            foreach ($result['warnings'] as $w) {
                $this->warn($w);
            }
        }

        Log::info('SAP journal sync completed', [
            'range' => $range,
            'label' => $label,
            'start' => $startDate->toDateString(),
            'end' => $endDate->toDateString(),
            'user_id' => $userId,
            'imported' => $imported,
            'skipped' => $skipped,
            'batch_number' => $batch,
        ]);

        return self::SUCCESS;
    }
}
