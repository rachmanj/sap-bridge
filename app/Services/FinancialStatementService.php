<?php

namespace App\Services;

use App\Models\Account;
use App\Models\JournalEntryLine;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinancialStatementService
{
    public function getBalanceSheet($asOfDate = null): array
    {
        $asOfDate = $asOfDate ? Carbon::parse($asOfDate) : Carbon::now();

        $assets = $this->getAccountBalances('ASSET', $asOfDate);
        $liabilities = $this->getAccountBalances('LIABILITY', $asOfDate);
        $equity = $this->getAccountBalances('EQUITY', $asOfDate);

        $totalAssets = $this->calculateTotal($assets);
        $totalLiabilities = $this->calculateTotal($liabilities);
        $totalEquity = $this->calculateTotal($equity);
        $totalLiabilitiesAndEquity = $totalLiabilities + $totalEquity;

        return [
            'as_of_date' => $asOfDate->format('Y-m-d'),
            'assets' => $this->organizeByHierarchy($assets),
            'liabilities' => $this->organizeByHierarchy($liabilities),
            'equity' => $this->organizeByHierarchy($equity),
            'totals' => [
                'total_assets' => $totalAssets,
                'total_liabilities' => $totalLiabilities,
                'total_equity' => $totalEquity,
                'total_liabilities_and_equity' => $totalLiabilitiesAndEquity,
                'balance' => $totalAssets - $totalLiabilitiesAndEquity,
            ],
        ];
    }

    public function getProfitLoss($startDate = null, $endDate = null): array
    {
        $startDate = $startDate ? Carbon::parse($startDate) : Carbon::now()->startOfMonth();
        $endDate = $endDate ? Carbon::parse($endDate) : Carbon::now()->endOfMonth();

        $revenue = $this->getAccountBalances('REVENUE', $endDate, $startDate);
        $expenses = $this->getAccountBalances('EXPENSE', $endDate, $startDate);

        $totalRevenue = $this->calculateTotal($revenue);
        $totalExpenses = $this->calculateTotal($expenses);
        $netIncome = $totalRevenue - $totalExpenses;

        return [
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'revenue' => $this->organizeByHierarchy($revenue),
            'expenses' => $this->organizeByHierarchy($expenses),
            'totals' => [
                'total_revenue' => $totalRevenue,
                'total_expenses' => $totalExpenses,
                'net_income' => $netIncome,
            ],
        ];
    }

    protected function getAccountBalances(string $accountType, Carbon $asOfDate, ?Carbon $startDate = null): array
    {
        $asOfDateStr = $asOfDate->format('Y-m-d');
        $startDateStr = $startDate ? $startDate->format('Y-m-d') : null;

        $balanceFormula = ($accountType === 'ASSET' || $accountType === 'EXPENSE')
            ? 'SUM(journal_entry_lines.debit_amount - journal_entry_lines.credit_amount)'
            : 'SUM(journal_entry_lines.credit_amount - journal_entry_lines.debit_amount)';

        $query = JournalEntryLine::query()
            ->select(
                'accounts.id',
                'accounts.code',
                'accounts.name',
                'accounts.account_type',
                'accounts.parent_id',
                'accounts.level',
                DB::raw($balanceFormula . ' as balance')
            )
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('accounts', 'journal_entry_lines.account_id', '=', 'accounts.id')
            ->where('accounts.account_type', $accountType)
            ->where('accounts.is_active', true)
            ->where('journal_entries.status', 'posted')
            ->where('journal_entries.posting_date', '<=', $asOfDateStr);

        if ($startDateStr) {
            $query->where('journal_entries.posting_date', '>=', $startDateStr);
        }

        return $query->groupBy('accounts.id', 'accounts.code', 'accounts.name', 'accounts.account_type', 'accounts.parent_id', 'accounts.level')
            ->orderBy('accounts.code')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'code' => $item->code,
                    'name' => $item->name,
                    'account_type' => $item->account_type,
                    'parent_id' => $item->parent_id,
                    'level' => $item->level,
                    'balance' => (float) $item->balance,
                ];
            })
            ->toArray();
    }

    public function getTrialBalance($asOfDate = null): array
    {
        $asOfDate = $asOfDate ? Carbon::parse($asOfDate) : Carbon::now();
        $asOfDateStr = $asOfDate->format('Y-m-d');

        // Get all accounts with their debit and credit balances
        $query = Account::query()
            ->select(
                'accounts.id',
                'accounts.code',
                'accounts.name',
                'accounts.account_type',
                'accounts.parent_id',
                'accounts.level',
                DB::raw('COALESCE(SUM(journal_entry_lines.debit_amount), 0) as total_debit'),
                DB::raw('COALESCE(SUM(journal_entry_lines.credit_amount), 0) as total_credit')
            )
            ->leftJoin('journal_entry_lines', 'accounts.id', '=', 'journal_entry_lines.account_id')
            ->leftJoin('journal_entries', function ($join) use ($asOfDateStr) {
                $join->on('journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
                    ->where('journal_entries.status', '=', 'posted')
                    ->where('journal_entries.posting_date', '<=', $asOfDateStr);
            })
            ->where('accounts.is_active', true)
            ->groupBy('accounts.id', 'accounts.code', 'accounts.name', 'accounts.account_type', 'accounts.parent_id', 'accounts.level')
            ->orderBy('accounts.code')
            ->havingRaw('SUM(journal_entry_lines.debit_amount) > 0 OR SUM(journal_entry_lines.credit_amount) > 0');

        $accounts = $query->get()
            ->map(function ($item) {
                $debit = (float) $item->total_debit;
                $credit = (float) $item->total_credit;

                // Calculate net balance (debit - credit)
                $netBalance = $debit - $credit;

                // For trial balance, show debit balance if positive, credit balance if negative
                // This is the standard accounting presentation
                $debitBalance = $netBalance > 0 ? $netBalance : 0;
                $creditBalance = $netBalance < 0 ? abs($netBalance) : 0;

                return [
                    'id' => $item->id,
                    'code' => $item->code,
                    'name' => $item->name,
                    'account_type' => $item->account_type,
                    'parent_id' => $item->parent_id,
                    'level' => $item->level,
                    'debit_balance' => $debitBalance,
                    'credit_balance' => $creditBalance,
                    'total_debit' => $debit,
                    'total_credit' => $credit,
                    'net_balance' => $netBalance,
                ];
            })
            ->filter(function ($item) {
                // Only include accounts with non-zero balances
                return abs($item['net_balance']) > 0.01;
            })
            ->values()
            ->toArray();

        $totalDebit = array_sum(array_column($accounts, 'debit_balance'));
        $totalCredit = array_sum(array_column($accounts, 'credit_balance'));

        return [
            'as_of_date' => $asOfDate->format('Y-m-d'),
            'accounts' => $accounts,
            'totals' => [
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'difference' => abs($totalDebit - $totalCredit),
                'is_balanced' => abs($totalDebit - $totalCredit) < 0.01, // Allow for floating point precision
            ],
        ];
    }

    protected function calculateTotal(array $accounts): float
    {
        return array_sum(array_column($accounts, 'balance'));
    }

    protected function organizeByHierarchy(array $accounts): array
    {
        $organized = [];
        $children = [];
        $accountMap = [];

        foreach ($accounts as $account) {
            $accountMap[$account['id']] = $account;
            if ($account['parent_id'] === null) {
                $organized[$account['id']] = $account;
                $organized[$account['id']]['children'] = [];
                $organized[$account['id']]['subtotal'] = 0;
            } else {
                $children[$account['id']] = $account;
            }
        }

        foreach ($children as $child) {
            if (isset($organized[$child['parent_id']])) {
                $organized[$child['parent_id']]['children'][] = $child;
                $organized[$child['parent_id']]['subtotal'] += $child['balance'];
            } else {
                $organized[$child['id']] = $child;
                $organized[$child['id']]['children'] = [];
                $organized[$child['id']]['subtotal'] = 0;
            }
        }

        foreach ($organized as &$account) {
            if (empty($account['children'])) {
                $account['subtotal'] = $account['balance'];
            } else {
                $account['subtotal'] += $account['balance'];
            }
        }

        return array_values($organized);
    }
}
