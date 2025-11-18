<?php

namespace App\Services;

use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AccountingDashboardService
{
    public function getDashboardStats($projectCode = null, $department = null, $unitNo = null, $startDate = null, $endDate = null): array
    {
        $startDate = $startDate ? Carbon::parse($startDate) : Carbon::now()->startOfMonth();
        $endDate = $endDate ? Carbon::parse($endDate) : Carbon::now()->endOfMonth();

        $baseQuery = JournalEntryLine::query()
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->where('journal_entries.status', 'posted')
            ->whereBetween('journal_entries.posting_date', [
                $startDate->format('Y-m-d'),
                $endDate->format('Y-m-d')
            ]);

        if ($projectCode) {
            $baseQuery->where('journal_entry_lines.project_code', $projectCode);
        }

        if ($department) {
            $baseQuery->where('journal_entry_lines.department_name', $department);
        }

        if ($unitNo) {
            $baseQuery->where('journal_entry_lines.unit_no', $unitNo);
        }

        $totalDebit = (clone $baseQuery)->sum('journal_entry_lines.debit_amount');
        $totalCredit = (clone $baseQuery)->sum('journal_entry_lines.credit_amount');
        $entryCount = (clone $baseQuery)->distinct('journal_entry_lines.journal_entry_id')->count('journal_entry_lines.journal_entry_id');

        $topAccounts = $this->getTopAccounts($baseQuery);
        $projectSummary = $this->getProjectSummary($startDate, $endDate, $department, $unitNo);
        $departmentSummary = $this->getDepartmentSummary($startDate, $endDate, $projectCode, $unitNo);
        $unitSummary = $this->getUnitSummary($startDate, $endDate, $projectCode, $department);
        $accountTypeBreakdown = $this->getAccountTypeBreakdown($baseQuery);
        $monthlyTrends = $this->getMonthlyTrends($startDate, $endDate, $projectCode, $department, $unitNo);

        return [
            'period' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
            'filters' => [
                'project_code' => $projectCode,
                'department' => $department,
                'unit_no' => $unitNo,
            ],
            'summary' => [
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'entry_count' => $entryCount,
                'net_amount' => $totalDebit - $totalCredit,
            ],
            'top_accounts' => $topAccounts,
            'project_summary' => $projectSummary,
            'department_summary' => $departmentSummary,
            'unit_summary' => $unitSummary,
            'account_type_breakdown' => $accountTypeBreakdown,
            'monthly_trends' => $monthlyTrends,
        ];
    }

    protected function getTopAccounts($baseQuery, int $limit = 10): array
    {
        return (clone $baseQuery)
            ->select(
                'journal_entry_lines.account_id',
                'accounts.code',
                'accounts.name',
                'accounts.account_type',
                DB::raw('SUM(journal_entry_lines.debit_amount + journal_entry_lines.credit_amount) as total_amount')
            )
            ->join('accounts', 'journal_entry_lines.account_id', '=', 'accounts.id')
            ->groupBy('journal_entry_lines.account_id', 'accounts.code', 'accounts.name', 'accounts.account_type')
            ->orderByDesc('total_amount')
            ->limit($limit)
            ->get()
            ->map(function ($item) {
                return [
                    'account_id' => $item->account_id,
                    'code' => $item->code,
                    'name' => $item->name,
                    'account_type' => $item->account_type,
                    'total_amount' => (float) $item->total_amount,
                ];
            })
            ->toArray();
    }

    protected function getProjectSummary($startDate, $endDate, $department = null, $unitNo = null): array
    {
        $query = JournalEntryLine::query()
            ->select(
                'journal_entry_lines.project_code',
                DB::raw('SUM(journal_entry_lines.debit_amount) as total_debit'),
                DB::raw('SUM(journal_entry_lines.credit_amount) as total_credit'),
                DB::raw('COUNT(DISTINCT journal_entry_lines.journal_entry_id) as entry_count')
            )
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->where('journal_entries.status', 'posted')
            ->whereBetween('journal_entries.posting_date', [
                $startDate->format('Y-m-d'),
                $endDate->format('Y-m-d')
            ])
            ->whereNotNull('journal_entry_lines.project_code')
            ->groupBy('journal_entry_lines.project_code')
            ->orderByDesc('total_debit');

        if ($department) {
            $query->where('journal_entry_lines.department_name', $department);
        }

        if ($unitNo) {
            $query->where('journal_entry_lines.unit_no', $unitNo);
        }

        return $query->get()
            ->map(function ($item) {
                return [
                    'project_code' => $item->project_code,
                    'total_debit' => (float) $item->total_debit,
                    'total_credit' => (float) $item->total_credit,
                    'net_amount' => (float) $item->total_debit - (float) $item->total_credit,
                    'entry_count' => (int) $item->entry_count,
                ];
            })
            ->toArray();
    }

    protected function getDepartmentSummary($startDate, $endDate, $projectCode = null, $unitNo = null): array
    {
        $query = JournalEntryLine::query()
            ->select(
                'journal_entry_lines.department_name',
                DB::raw('SUM(journal_entry_lines.debit_amount) as total_debit'),
                DB::raw('SUM(journal_entry_lines.credit_amount) as total_credit'),
                DB::raw('COUNT(DISTINCT journal_entry_lines.journal_entry_id) as entry_count')
            )
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->where('journal_entries.status', 'posted')
            ->whereBetween('journal_entries.posting_date', [
                $startDate->format('Y-m-d'),
                $endDate->format('Y-m-d')
            ])
            ->whereNotNull('journal_entry_lines.department_name')
            ->groupBy('journal_entry_lines.department_name')
            ->orderByDesc('total_debit');

        if ($projectCode) {
            $query->where('journal_entry_lines.project_code', $projectCode);
        }

        if ($unitNo) {
            $query->where('journal_entry_lines.unit_no', $unitNo);
        }

        return $query->get()
            ->map(function ($item) {
                return [
                    'department_name' => $item->department_name,
                    'total_debit' => (float) $item->total_debit,
                    'total_credit' => (float) $item->total_credit,
                    'net_amount' => (float) $item->total_debit - (float) $item->total_credit,
                    'entry_count' => (int) $item->entry_count,
                ];
            })
            ->toArray();
    }

    protected function getUnitSummary($startDate, $endDate, $projectCode = null, $department = null): array
    {
        $query = JournalEntryLine::query()
            ->select(
                'journal_entry_lines.unit_no',
                DB::raw('SUM(journal_entry_lines.debit_amount) as total_debit'),
                DB::raw('SUM(journal_entry_lines.credit_amount) as total_credit'),
                DB::raw('COUNT(DISTINCT journal_entry_lines.journal_entry_id) as entry_count')
            )
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->where('journal_entries.status', 'posted')
            ->whereBetween('journal_entries.posting_date', [
                $startDate->format('Y-m-d'),
                $endDate->format('Y-m-d')
            ])
            ->whereNotNull('journal_entry_lines.unit_no')
            ->groupBy('journal_entry_lines.unit_no')
            ->orderByDesc('total_debit');

        if ($projectCode) {
            $query->where('journal_entry_lines.project_code', $projectCode);
        }

        if ($department) {
            $query->where('journal_entry_lines.department_name', $department);
        }

        return $query->get()
            ->map(function ($item) {
                return [
                    'unit_no' => $item->unit_no,
                    'total_debit' => (float) $item->total_debit,
                    'total_credit' => (float) $item->total_credit,
                    'net_amount' => (float) $item->total_debit - (float) $item->total_credit,
                    'entry_count' => (int) $item->entry_count,
                ];
            })
            ->toArray();
    }

    protected function getAccountTypeBreakdown($baseQuery): array
    {
        return (clone $baseQuery)
            ->select(
                'accounts.account_type',
                DB::raw('SUM(journal_entry_lines.debit_amount + journal_entry_lines.credit_amount) as total_amount')
            )
            ->join('accounts', 'journal_entry_lines.account_id', '=', 'accounts.id')
            ->groupBy('accounts.account_type')
            ->get()
            ->map(function ($item) {
                return [
                    'account_type' => $item->account_type,
                    'total_amount' => (float) $item->total_amount,
                ];
            })
            ->toArray();
    }

    protected function getMonthlyTrends($startDate = null, $endDate = null, $projectCode = null, $department = null, $unitNo = null): array
    {
        $startDate = $startDate ? Carbon::parse($startDate) : Carbon::now()->startOfMonth();
        $endDate = $endDate ? Carbon::parse($endDate) : Carbon::now()->endOfMonth();

        $query = JournalEntryLine::query()
            ->select(
                DB::raw("DATE_FORMAT(journal_entries.posting_date, '%Y-%m') as month"),
                DB::raw('SUM(journal_entry_lines.debit_amount) as total_debit'),
                DB::raw('SUM(journal_entry_lines.credit_amount) as total_credit')
            )
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->where('journal_entries.status', 'posted')
            ->whereBetween('journal_entries.posting_date', [
                $startDate->format('Y-m-d'),
                $endDate->format('Y-m-d')
            ])
            ->groupBy('month')
            ->orderBy('month');

        if ($projectCode) {
            $query->where('journal_entry_lines.project_code', $projectCode);
        }

        if ($department) {
            $query->where('journal_entry_lines.department_name', $department);
        }

        if ($unitNo) {
            $query->where('journal_entry_lines.unit_no', $unitNo);
        }

        return $query->get()
            ->map(function ($item) {
                return [
                    'month' => $item->month,
                    'total_debit' => (float) $item->total_debit,
                    'total_credit' => (float) $item->total_credit,
                    'net_amount' => (float) $item->total_debit - (float) $item->total_credit,
                ];
            })
            ->toArray();
    }
}

