<?php

use App\Http\Controllers\Api\Accounting\AccountStatementApiController;
use Illuminate\Support\Facades\Route;

Route::middleware('api.key')->group(function () {
    Route::get('account-statements', [AccountStatementApiController::class, 'show'])
        ->name('api.account-statements.show');
});


