<?php

namespace App\Services;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class JournalEntryImportService
{
    protected array $accountCache = [];
    protected array $errors = [];
    protected array $warnings = [];
    protected int $imported = 0;
    protected int $skipped = 0;
    protected ?int $batchNumber = null;
    protected ?int $userId = null;
    protected bool $rejectUnbalanced = true;

    public function __construct(?int $userId = null, bool $rejectUnbalanced = true)
    {
        $this->userId = $userId ?? auth()->id() ?? 1;
        $this->batchNumber = $this->generateBatchNumber();
        $this->rejectUnbalanced = $rejectUnbalanced;
    }

    public function import(Collection $rows, bool $skipDuplicates = true): array
    {
        $this->accountCache = [];
        $this->errors = [];
        $this->warnings = [];
        $this->imported = 0;
        $this->skipped = 0;

        DB::beginTransaction();

        try {
            $groupedEntries = $this->groupRowsByTransaction($rows);

            foreach ($groupedEntries as $txNum => $entryRows) {
                if ($skipDuplicates && JournalEntry::where('tx_num', $txNum)->exists()) {
                    $this->skipped++;
                    continue;
                }

                $this->createJournalEntry($entryRows);
            }

            if (!empty($this->errors) && $this->rejectUnbalanced) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'Import failed due to validation errors. No entries were imported.',
                    'imported' => 0,
                    'skipped' => $this->skipped,
                    'errors' => $this->errors,
                    'warnings' => $this->warnings,
                ];
            }

            DB::commit();

            return [
                'success' => true,
                'imported' => $this->imported,
                'skipped' => $this->skipped,
                'errors' => $this->errors,
                'warnings' => $this->warnings,
                'batch_number' => $this->batchNumber,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Journal entry import failed: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $this->errors,
                'warnings' => $this->warnings,
            ];
        }
    }

    protected function groupRowsByTransaction(Collection $rows): array
    {
        $grouped = [];
        $headerRow = null;

        foreach ($rows as $index => $row) {
            $rowArray = $row instanceof Collection ? $row->toArray() : (array) $row;
            
            if ($index === 0) {
                $headerRow = $rowArray;
                continue;
            }

            $txNum = $this->getValue($rowArray, 'tx_num', $headerRow);
            if (empty($txNum)) {
                $this->errors[] = "Row " . ($index + 2) . ": Missing transaction number";
                continue;
            }

            if (!isset($grouped[$txNum])) {
                $grouped[$txNum] = [];
            }

            $grouped[$txNum][] = [
                'row' => $rowArray,
                'header' => $headerRow,
                'row_number' => $index + 2,
            ];
        }

        return $grouped;
    }

    protected function createJournalEntry(array $entryRows): void
    {
        if (empty($entryRows)) {
            return;
        }

        $firstRow = $entryRows[0];
        $row = $firstRow['row'];
        $header = $firstRow['header'];

        $entryDate = $this->parseDate($this->getValue($row, 'create_date', $header));
        $postingDate = $this->parseDate($this->getValue($row, 'posting_date', $header));
        $txNum = $this->getValue($row, 'tx_num', $header);
        $docNum = $this->getValue($row, 'doc_num', $header);
        $docType = $this->getValue($row, 'doc_type', $header);
        $projectCode = $this->getValue($row, 'project_code', $header);
        $sapUser = $this->getValue($row, 'user_code', $header);
        $userName = $this->getValue($row, 'user_name', $header);
        $description = $this->getValue($row, 'remarks', $header) ?: $docType;

        if (!$entryDate || !$postingDate) {
            $this->errors[] = "Transaction {$txNum}: Invalid dates";
            return;
        }

        $totalDebit = 0;
        $totalCredit = 0;
        $validLines = [];

        foreach ($entryRows as $entryRow) {
            $lineRow = $entryRow['row'];
            $lineHeader = $entryRow['header'];

            $accountCode = $this->getValue($lineRow, 'account', $lineHeader);
            $accountName = $this->getValue($lineRow, 'account_name', $lineHeader);
            $debit = $this->parseDecimal($this->getValue($lineRow, 'debit', $lineHeader));
            $credit = $this->parseDecimal($this->getValue($lineRow, 'credit', $lineHeader));
            $fcDebit = $this->parseDecimal($this->getValue($lineRow, 'fc_debit', $lineHeader));
            $fcCredit = $this->parseDecimal($this->getValue($lineRow, 'fc_credit', $lineHeader));

            if (empty($accountCode)) {
                $this->errors[] = "Transaction {$txNum}, Row {$entryRow['row_number']}: Missing account code";
                continue;
            }

            if ($debit === 0.0 && $credit === 0.0) {
                $this->warnings[] = "Transaction {$txNum}, Row {$entryRow['row_number']}: Skipped zero-value line";
                continue;
            }

            $totalDebit += $debit;
            $totalCredit += $credit;

            $validLines[] = [
                'row' => $entryRow,
                'debit' => $debit,
                'credit' => $credit,
                'fc_debit' => $fcDebit,
                'fc_credit' => $fcCredit,
            ];
        }

        $difference = abs($totalDebit - $totalCredit);
        $isBalanced = $difference < 0.01;

        if (!$isBalanced) {
            $errorMessage = "Transaction {$txNum} (Doc: {$docNum}): Unbalanced entry - Debit: " . number_format($totalDebit, 2) . ", Credit: " . number_format($totalCredit, 2) . ", Difference: " . number_format($difference, 2);
            
            if ($this->rejectUnbalanced) {
                $this->errors[] = $errorMessage . " - Entry rejected";
                return;
            } else {
                $this->warnings[] = $errorMessage . " - Entry imported with warning";
            }
        }

        $journalEntry = JournalEntry::create([
            'entry_date' => $entryDate,
            'posting_date' => $postingDate,
            'tx_num' => $txNum,
            'doc_num' => $docNum,
            'doc_type' => $docType,
            'description' => $description,
            'project_code' => $projectCode,
            'status' => 'posted',
            'sap_user' => $sapUser,
            'user_name' => $userName,
            'created_by_user_id' => $this->userId,
            'batch_number' => $this->batchNumber,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'is_balanced' => $isBalanced,
        ]);

        $lineNumber = 1;
        foreach ($validLines as $lineData) {
            $entryRow = $lineData['row'];
            $lineRow = $entryRow['row'];
            $lineHeader = $entryRow['header'];

            $accountCode = $this->getValue($lineRow, 'account', $lineHeader);
            $accountName = $this->getValue($lineRow, 'account_name', $lineHeader);
            $debit = $lineData['debit'];
            $credit = $lineData['credit'];
            $fcDebit = $lineData['fc_debit'];
            $fcCredit = $lineData['fc_credit'];
            $unitNo = $this->getValue($lineRow, 'unit_no', $lineHeader);
            $department = $this->getValue($lineRow, 'department', $lineHeader);
            $lineDescription = $this->getValue($lineRow, 'remarks', $lineHeader) ?: $accountName;

            $account = $this->getOrCreateAccount($accountCode, $accountName);

            JournalEntryLine::create([
                'journal_entry_id' => $journalEntry->id,
                'account_id' => $account->id,
                'line_number' => $lineNumber++,
                'description' => $lineDescription,
                'unit_no' => $unitNo,
                'project_code' => $projectCode,
                'department_name' => $department,
                'debit_amount' => $debit,
                'credit_amount' => $credit,
                'fc_debit_amount' => $fcDebit,
                'fc_credit_amount' => $fcCredit,
            ]);
        }

        $this->imported++;
    }

    protected function getValue(array $row, string $key, ?array $header = null): ?string
    {
        if ($header) {
            $index = array_search(strtolower($key), array_map('strtolower', $header));
            if ($index !== false && isset($row[$index])) {
                return trim((string) $row[$index]) ?: null;
            }
        }

        $keyMap = [
            'create_date' => 0,
            'posting_date' => 1,
            'tx_num' => 2,
            'doc_num' => 3,
            'doc_type' => 4,
            'project_code' => 5,
            'department' => 6,
            'account' => 7,
            'account_name' => 8,
            'debit' => 9,
            'credit' => 10,
            'fc_debit' => 11,
            'fc_credit' => 12,
            'unit_no' => 13,
            'remarks' => 14,
            'user_code' => 15,
            'user_name' => 16,
        ];

        $index = $keyMap[$key] ?? null;
        if ($index !== null && isset($row[$index])) {
            return trim((string) $row[$index]) ?: null;
        }

        return null;
    }

    protected function parseDate(?string $date): ?Carbon
    {
        if (empty($date)) {
            return null;
        }

        try {
            if (strpos($date, '.') !== false) {
                return Carbon::createFromFormat('d.m.Y', $date);
            }
            return Carbon::parse($date);
        } catch (\Exception $e) {
            return null;
        }
    }

    protected function parseDecimal(?string $value): float
    {
        if (empty($value) || $value === '0' || $value === '0.00') {
            return 0.0;
        }

        return (float) str_replace(',', '', $value);
    }

    protected function getOrCreateAccount(string $code, ?string $name): Account
    {
        if (isset($this->accountCache[$code])) {
            return $this->accountCache[$code];
        }

        $account = Account::where('code', $code)->first();

        if (!$account) {
            $accountType = $this->determineAccountType($code);
            $account = Account::create([
                'code' => $code,
                'name' => $name ?: "Account {$code}",
                'account_type' => $accountType,
                'level' => 1,
                'is_active' => true,
            ]);
            $this->warnings[] = "Auto-created account: {$code} - {$account->name}";
        }

        $this->accountCache[$code] = $account;
        return $account;
    }

    protected function determineAccountType(string $code): string
    {
        $firstDigit = substr($code, 0, 1);
        return match ($firstDigit) {
            '1' => 'ASSET',
            '2' => 'LIABILITY',
            '3' => 'EQUITY',
            '4' => 'REVENUE',
            '5', '6', '7', '8', '9' => 'EXPENSE',
            default => 'ASSET',
        };
    }

    protected function generateBatchNumber(): int
    {
        $lastBatch = JournalEntry::max('batch_number') ?? 0;
        return $lastBatch + 1;
    }
}

