<?php

namespace App\Http\Controllers\Api\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Services\AccountStatementService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountStatementApiController extends Controller
{
    public function __construct(protected AccountStatementService $service)
    {
    }

    public function show(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'account_code' => ['required', 'string', 'exists:accounts,code'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);

        $start = Carbon::createFromFormat('Y-m-d', $validated['start_date']);
        $end = Carbon::createFromFormat('Y-m-d', $validated['end_date']);

        if ($start->diffInMonths($end) > 6) {
            return response()->json([
                'message' => 'Date range cannot exceed 6 months.',
            ], 422);
        }

        $account = Account::where('code', $validated['account_code'])
            ->where('is_active', true)
            ->first();

        if (!$account) {
            return response()->json([
                'message' => 'Account not found or inactive.',
            ], 404);
        }

        $data = $this->service->getAccountStatement(
            $account->id,
            $validated['start_date'],
            $validated['end_date']
        );

        return response()->json($data);
    }
}


