<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Services\AccountStatementService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountStatementController extends Controller
{
    protected AccountStatementService $service;

    public function __construct(AccountStatementService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request): View
    {
        $accounts = Account::active()->orderBy('code')->get();
        $accountId = $request->input('account_id');

        if ($accountId) {
            $startDate = $request->input('start_date', date('Y-01-01'));
            $endDate = $request->input('end_date', date('Y-12-31'));
            $data = $this->service->getAccountStatement($accountId, $startDate, $endDate);
        } else {
            $data = null;
        }

        return view('accounting.account-statements.index', [
            'accounts' => $accounts,
            'data' => $data,
            'accountId' => $accountId,
            'startDate' => $request->input('start_date', date('Y-01-01')),
            'endDate' => $request->input('end_date', date('Y-12-31')),
        ]);
    }
}
