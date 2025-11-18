<?php

namespace App\Services;

use App\Models\Account;
use App\Models\JournalEntryLine;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AccountStatementService
{
    public function getAccountStatement(int $accountId, $startDate = null, $endDate = null): array
    {
        $account = Account::findOrFail($accountId);
        
        $startDate = $startDate ? Carbon::parse($startDate) : Carbon::now()->startOfYear();
        $endDate = $endDate ? Carbon::parse($endDate) : Carbon::now()->endOfYear();

        $openingBalance = $this->getOpeningBalance($accountId, $startDate);
        $transactions = $this->getTransactions($accountId, $startDate, $endDate);
        
        $runningBalance = $openingBalance;
        $transactionsWithBalance = [];
        
        foreach ($transactions as $transaction) {
            if ($account->account_type === 'ASSET' || $account->account_type === 'EXPENSE') {
                $runningBalance += ($transaction['debit_amount'] - $transaction['credit_amount']);
            } else {
                $runningBalance += ($transaction['credit_amount'] - $transaction['debit_amount']);
            }
            
            $transactionsWithBalance[] = array_merge($transaction, [
                'running_balance' => $runningBalance,
            ]);
        }

        $closingBalance = $runningBalance;

        return [
            'account' => [
                'id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'account_type' => $account->account_type,
            ],
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'opening_balance' => $openingBalance,
            'closing_balance' => $closingBalance,
            'transactions' => $transactionsWithBalance,
            'summary' => [
                'total_debit' => array_sum(array_column($transactions, 'debit_amount')),
                'total_credit' => array_sum(array_column($transactions, 'credit_amount')),
                'transaction_count' => count($transactions),
            ],
        ];
    }

    protected function getOpeningBalance(int $accountId, Carbon $startDate): float
    {
        $account = Account::find($accountId);
        
        $balance = JournalEntryLine::query()
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('accounts', 'journal_entry_lines.account_id', '=', 'accounts.id')
            ->where('journal_entry_lines.account_id', $accountId)
            ->where('journal_entries.status', 'posted')
            ->where('journal_entries.posting_date', '<', $startDate->format('Y-m-d'));

        if ($account->account_type === 'ASSET' || $account->account_type === 'EXPENSE') {
            $balance = $balance->selectRaw('COALESCE(SUM(journal_entry_lines.debit_amount - journal_entry_lines.credit_amount), 0) as balance');
        } else {
            $balance = $balance->selectRaw('COALESCE(SUM(journal_entry_lines.credit_amount - journal_entry_lines.debit_amount), 0) as balance');
        }

        return (float) ($balance->first()->balance ?? 0);
    }

    protected function getTransactions(int $accountId, Carbon $startDate, Carbon $endDate): array
    {
        return JournalEntryLine::query()
            ->select(
                'journal_entry_lines.*',
                'journal_entries.posting_date',
                'journal_entries.doc_num',
                'journal_entries.doc_type',
                'journal_entries.description as entry_description',
                'journal_entries.tx_num'
            )
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->where('journal_entry_lines.account_id', $accountId)
            ->where('journal_entries.status', 'posted')
            ->whereBetween('journal_entries.posting_date', [
                $startDate->format('Y-m-d'),
                $endDate->format('Y-m-d')
            ])
            ->orderBy('journal_entries.posting_date')
            ->orderBy('journal_entry_lines.id')
            ->get()
            ->map(function ($line) {
                return [
                    'id' => $line->id,
                    'posting_date' => $line->posting_date,
                    'doc_num' => $line->doc_num,
                    'doc_type' => $line->doc_type,
                    'tx_num' => $line->tx_num,
                    'description' => $line->description ?: $line->entry_description,
                    'debit_amount' => (float) $line->debit_amount,
                    'credit_amount' => (float) $line->credit_amount,
                    'project_code' => $line->project_code,
                    'department_name' => $line->department_name,
                    'unit_no' => $line->unit_no,
                ];
            })
            ->toArray();
    }
}

