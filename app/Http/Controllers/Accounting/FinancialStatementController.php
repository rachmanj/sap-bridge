<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Services\FinancialStatementService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialStatementController extends Controller
{
    protected FinancialStatementService $service;

    public function __construct(FinancialStatementService $service)
    {
        $this->service = $service;
    }

    public function balanceSheet(Request $request): View
    {
        $asOfDate = $request->input('as_of_date', date('Y-m-d'));
        $data = $this->service->getBalanceSheet($asOfDate);

        return view('accounting.financial-statements.balance-sheet', [
            'data' => $data,
            'asOfDate' => $asOfDate,
        ]);
    }

    public function profitLoss(Request $request): View
    {
        $startDate = $request->input('start_date', date('Y-m-01'));
        $endDate = $request->input('end_date', date('Y-m-t'));
        $data = $this->service->getProfitLoss($startDate, $endDate);

        return view('accounting.financial-statements.profit-loss', [
            'data' => $data,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }

    public function trialBalance(Request $request): View
    {
        $asOfDate = $request->input('as_of_date', date('Y-m-d'));
        $data = $this->service->getTrialBalance($asOfDate);

        return view('accounting.financial-statements.trial-balance', [
            'data' => $data,
            'asOfDate' => $asOfDate,
        ]);
    }
}
