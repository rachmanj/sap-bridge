<?php

namespace App\Services;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OpeningBalanceService
{
    protected const OPENING_BALANCE_TX_NUM_PREFIX = 'OB-';
    protected const OPENING_BALANCE_DOC_TYPE = 'Opening Balance';

    public function createOpeningBalanceEntry(
        array $balances,
        string $postingDate = '2024-12-31',
        ?int $userId = null
    ): array {
        $userId = $userId ?? auth()->id() ?? 1;
        $postingDate = Carbon::parse($postingDate);
        $txNum = $this->generateTxNum($postingDate);

        if (JournalEntry::where('tx_num', $txNum)->exists()) {
            return [
                'success' => false,
                'message' => "Opening balance entry with tx_num '{$txNum}' already exists. Use a different date or delete the existing entry first.",
            ];
        }

        $totalDebit = 0;
        $totalCredit = 0;
        $lines = [];

        DB::beginTransaction();

        try {
            foreach ($balances as $balanceData) {
                $accountCode = $balanceData['account_code'] ?? null;
                $amount = (float) ($balanceData['amount'] ?? 0);
                $description = $balanceData['description'] ?? "Opening Balance - {$accountCode}";

                if (!$accountCode || $amount == 0) {
                    continue;
                }

                $account = Account::where('code', $accountCode)->first();
                if (!$account) {
                    throw new \Exception("Account with code '{$accountCode}' not found.");
                }

                $debitAmount = 0;
                $creditAmount = 0;

                if ($account->account_type === 'ASSET' || $account->account_type === 'EXPENSE') {
                    if ($amount > 0) {
                        $debitAmount = $amount;
                    } else {
                        $creditAmount = abs($amount);
                    }
                } else {
                    if ($amount > 0) {
                        $creditAmount = $amount;
                    } else {
                        $debitAmount = abs($amount);
                    }
                }

                $totalDebit += $debitAmount;
                $totalCredit += $creditAmount;

                $lines[] = [
                    'account' => $account,
                    'debit_amount' => $debitAmount,
                    'credit_amount' => $creditAmount,
                    'description' => $description,
                ];
            }

            $difference = abs($totalDebit - $totalCredit);
            if ($difference > 0.01) {
                throw new \Exception(
                    "Opening balance entry is not balanced. " .
                    "Total Debit: " . number_format($totalDebit, 2) . ", " .
                    "Total Credit: " . number_format($totalCredit, 2) . ", " .
                    "Difference: " . number_format($difference, 2)
                );
            }

            $journalEntry = JournalEntry::create([
                'entry_date' => $postingDate->format('Y-m-d'),
                'posting_date' => $postingDate->format('Y-m-d'),
                'tx_num' => $txNum,
                'doc_num' => $txNum,
                'doc_type' => self::OPENING_BALANCE_DOC_TYPE,
                'description' => "Opening Balance as of {$postingDate->format('Y-m-d')}",
                'status' => 'posted',
                'created_by_user_id' => $userId,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'is_balanced' => true,
            ]);

            $lineNumber = 1;
            foreach ($lines as $lineData) {
                JournalEntryLine::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id' => $lineData['account']->id,
                    'line_number' => $lineNumber++,
                    'description' => $lineData['description'],
                    'debit_amount' => $lineData['debit_amount'],
                    'credit_amount' => $lineData['credit_amount'],
                ]);
            }

            DB::commit();

            return [
                'success' => true,
                'message' => "Opening balance entry created successfully.",
                'journal_entry_id' => $journalEntry->id,
                'tx_num' => $txNum,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'line_count' => count($lines),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Opening balance creation failed', [
                'error' => $e->getMessage(),
                'posting_date' => $postingDate->format('Y-m-d'),
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function validateOpeningBalance(array $balances): array
    {
        $errors = [];
        $warnings = [];
        $totalDebit = 0;
        $totalCredit = 0;
        $accountsNotFound = [];

        foreach ($balances as $index => $balanceData) {
            $accountCode = $balanceData['account_code'] ?? null;
            $amount = (float) ($balanceData['amount'] ?? 0);

            if (!$accountCode) {
                $errors[] = "Row " . ($index + 1) . ": Missing account_code";
                continue;
            }

            if ($amount == 0) {
                $warnings[] = "Row " . ($index + 1) . ": Account '{$accountCode}' has zero amount (will be skipped)";
                continue;
            }

            $account = Account::where('code', $accountCode)->first();
            if (!$account) {
                $accountsNotFound[] = $accountCode;
                $errors[] = "Row " . ($index + 1) . ": Account '{$accountCode}' not found in Chart of Accounts";
                continue;
            }

            $debitAmount = 0;
            $creditAmount = 0;

            if ($account->account_type === 'ASSET' || $account->account_type === 'EXPENSE') {
                if ($amount > 0) {
                    $debitAmount = $amount;
                } else {
                    $creditAmount = abs($amount);
                }
            } else {
                if ($amount > 0) {
                    $creditAmount = $amount;
                } else {
                    $debitAmount = abs($amount);
                }
            }

            $totalDebit += $debitAmount;
            $totalCredit += $creditAmount;
        }

        $difference = abs($totalDebit - $totalCredit);
        if ($difference > 0.01) {
            $errors[] = "Opening balance is not balanced. " .
                "Total Debit: " . number_format($totalDebit, 2) . ", " .
                "Total Credit: " . number_format($totalCredit, 2) . ", " .
                "Difference: " . number_format($difference, 2);
        }

        return [
            'is_valid' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'difference' => $difference,
            'accounts_not_found' => array_unique($accountsNotFound),
        ];
    }

    public function getExistingOpeningBalance(string $postingDate = '2024-12-31'): ?JournalEntry
    {
        $txNum = $this->generateTxNum(Carbon::parse($postingDate));
        return JournalEntry::where('tx_num', $txNum)
            ->where('doc_type', self::OPENING_BALANCE_DOC_TYPE)
            ->first();
    }

    protected function generateTxNum(Carbon $date): string
    {
        return self::OPENING_BALANCE_TX_NUM_PREFIX . $date->format('Ymd');
    }
}

