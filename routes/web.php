<?php

use App\Http\Controllers\Accounting\AccountImportController;
use App\Http\Controllers\Accounting\AccountStatementController;
use App\Http\Controllers\Accounting\AccountingDashboardController;
use App\Http\Controllers\Accounting\FinancialStatementController;
use App\Http\Controllers\Accounting\JournalEntryImportController;
use App\Http\Controllers\Accounting\SapSyncController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('password', [ProfileController::class, 'showPasswordForm'])->name('password');
        Route::post('password', [ProfileController::class, 'updatePassword'])->name('password.update');
    });

    Route::resource('users', UserController::class)
        ->middleware('can:manage users');

    Route::resource('roles', RoleController::class)
        ->middleware('can:manage roles');

    Route::get('permissions', [PermissionController::class, 'index'])
        ->name('permissions.index')
        ->middleware('can:manage permissions');

    Route::prefix('accounting')->name('accounting.')->group(function () {
        Route::prefix('accounts')->name('accounts.')->group(function () {
            Route::get('import', [AccountImportController::class, 'show'])->name('import');
            Route::post('import', [AccountImportController::class, 'import'])->name('import.store');
        });

        Route::prefix('journal-entries')->name('journal-entries.')->group(function () {
            Route::get('import', [JournalEntryImportController::class, 'show'])->name('import');
            Route::post('import', [JournalEntryImportController::class, 'import'])->name('import.store');
        });

        Route::prefix('sap-sync')->name('sap-sync.')->middleware('can:sap-sync')->group(function () {
            Route::get('/', [SapSyncController::class, 'index'])->name('index');
            Route::post('preview', [SapSyncController::class, 'preview'])->name('preview');
            Route::post('confirm', [SapSyncController::class, 'confirm'])->name('confirm');
            Route::delete('batches/{batchNumber}', [SapSyncController::class, 'rollback'])->name('rollback');
        });

        Route::prefix('financial-statements')->name('financial-statements.')->group(function () {
            Route::get('balance-sheet', [FinancialStatementController::class, 'balanceSheet'])->name('balance-sheet');
            Route::get('profit-loss', [FinancialStatementController::class, 'profitLoss'])->name('profit-loss');
            Route::get('trial-balance', [FinancialStatementController::class, 'trialBalance'])->name('trial-balance');
        });

        Route::prefix('account-statements')->name('account-statements.')->group(function () {
            Route::get('/', [AccountStatementController::class, 'index'])->name('index');
        });

        Route::get('dashboard', [AccountingDashboardController::class, 'index'])->name('dashboard');
    });
});
