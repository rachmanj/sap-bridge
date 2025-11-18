<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Services\AccountingDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountingDashboardController extends Controller
{
    protected AccountingDashboardService $service;

    public function __construct(AccountingDashboardService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request): View
    {
        $projectCode = $request->input('project_code');
        $department = $request->input('department');
        $unitNo = $request->input('unit_no');
        $startDate = $request->input('start_date', date('Y-m-01'));
        $endDate = $request->input('end_date', date('Y-m-t'));

        $data = $this->service->getDashboardStats($projectCode, $department, $unitNo, $startDate, $endDate);

        $projects = \DB::table('journal_entry_lines')
            ->whereNotNull('project_code')
            ->distinct()
            ->pluck('project_code')
            ->sort()
            ->values();

        $departments = \DB::table('journal_entry_lines')
            ->whereNotNull('department_name')
            ->distinct()
            ->pluck('department_name')
            ->sort()
            ->values();

        $units = \DB::table('journal_entry_lines')
            ->whereNotNull('unit_no')
            ->distinct()
            ->pluck('unit_no')
            ->sort()
            ->values();

        return view('accounting.dashboard.index', [
            'data' => $data,
            'projects' => $projects,
            'departments' => $departments,
            'units' => $units,
            'filters' => [
                'project_code' => $projectCode,
                'department' => $department,
                'unit_no' => $unitNo,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ]);
    }
}
