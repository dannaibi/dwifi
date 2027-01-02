<?php

use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\InsightsController;
use App\Http\Controllers\Admin\LiveController;
use App\Http\Controllers\Admin\NetworkController;
use App\Http\Controllers\Admin\OperationsController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Cashier\PosController;
use App\Http\Controllers\Portal\CaptivePortalController;
use App\Http\Controllers\Reseller\ResellerDashboardController;
use App\Http\Controllers\Webhook\PaystackWebhookController;
use Illuminate\Support\Facades\Route;

// Public Captive Portal (default landing page)
Route::get('/', fn () => redirect()->route('portal.index'));

Route::prefix('portal')->name('portal.')->group(function () {
    Route::get('/', [CaptivePortalController::class, 'index'])->name('index');
    Route::post('/voucher-login', [CaptivePortalController::class, 'loginVoucher'])
        ->middleware('throttle:12,1')
        ->name('voucher-login');
    Route::post('/check-voucher', [CaptivePortalController::class, 'checkVoucher'])
        ->middleware('throttle:20,1')
        ->name('check-voucher');
    Route::get('/voucher-status-api', [CaptivePortalController::class, 'voucherStatusApi'])
        ->middleware('throttle:30,1')
        ->name('voucher-status-api');
    Route::get('/status', [CaptivePortalController::class, 'status'])->name('status');
    Route::post('/checkout/{package}', [CaptivePortalController::class, 'checkout'])->name('checkout');
    Route::get('/order/{orderNo}', [CaptivePortalController::class, 'order'])->name('order');
    Route::post('/order/{orderNo}/claim-transfer', [CaptivePortalController::class, 'claimTransfer'])->name('claim-transfer');
    Route::get('/lang/{code}', [CaptivePortalController::class, 'setLanguage'])->name('lang');
    Route::get('/speedtest', [CaptivePortalController::class, 'speedTest'])->name('speedtest');
    Route::get('/manifest.webmanifest', [CaptivePortalController::class, 'manifest'])->name('manifest');
});

// Paystack Webhook (CSRF exempt in bootstrap/app.php)
Route::post('/webhooks/paystack', PaystackWebhookController::class)->name('webhooks.paystack');

// Staff Authentication
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Reseller Self-Service Portal
Route::middleware(['auth', 'role:super_admin,reseller'])->prefix('reseller')->name('reseller.')->group(function () {
    Route::get('/', [ResellerDashboardController::class, 'index'])->name('dashboard');
});

// Cashier POS
Route::middleware(['auth', 'role:super_admin,cashier,accountant'])->prefix('cashier')->name('cashier.')->group(function () {
    Route::get('/pos', [PosController::class, 'index'])->name('pos');
    Route::post('/shift/open', [PosController::class, 'openShift'])->name('shift.open');
    Route::post('/shift/close', [PosController::class, 'closeShift'])->name('shift.close');
    Route::post('/sell', [PosController::class, 'sell'])->name('sell');
    Route::get('/receipt/{sale}', [PosController::class, 'receipt'])->name('receipt');
});

// Admin Console
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Network
    Route::middleware('role:super_admin,network_admin')->prefix('network')->name('network.')->group(function () {
        Route::get('/routers', [NetworkController::class, 'routers'])->name('routers');
        Route::post('/routers/{router}/test', [NetworkController::class, 'testRouter'])->name('routers.test');
        Route::get('/access-points', [NetworkController::class, 'accessPoints'])->name('access-points');
        Route::post('/access-points', [NetworkController::class, 'storeAccessPoint'])->name('access-points.store');
        Route::get('/commands', [NetworkController::class, 'commands'])->name('commands');
        Route::post('/commands/{command}/run', [NetworkController::class, 'runCommand'])->name('commands.run');
        Route::get('/sessions', [NetworkController::class, 'sessions'])->name('sessions');
        Route::post('/sessions/sync', [NetworkController::class, 'syncSessions'])->name('sessions.sync');
        Route::post('/sessions/{session}/kick', [NetworkController::class, 'kickSession'])->name('sessions.kick');
        Route::post('/commands/retry-all', [NetworkController::class, 'retryAllCommands'])->name('commands.retry-all');
        Route::get('/reconcile', [NetworkController::class, 'reconcile'])->name('reconcile');
        Route::post('/reconcile', [NetworkController::class, 'reconcileFix'])->name('reconcile.fix');
    });

    // Live data (JSON), command palette search & insights
    Route::get('/api/router-stats', [LiveController::class, 'routerStats'])->middleware('role:super_admin,network_admin')->name('api.router-stats');
    Route::get('/api/search', [LiveController::class, 'search'])->name('api.search');
    Route::get('/alerts', [InsightsController::class, 'alerts'])->name('alerts');
    Route::get('/analytics', [InsightsController::class, 'analytics'])->middleware('role:super_admin,accountant')->name('analytics');
    Route::get('/settings', [SettingsController::class, 'index'])->middleware('role:super_admin')->name('settings');
    Route::post('/settings', [SettingsController::class, 'update'])->middleware('role:super_admin')->name('settings.update');

    // Packages
    Route::middleware('role:super_admin')->prefix('packages')->name('packages.')->group(function () {
        Route::get('/', [PackageController::class, 'index'])->name('index');
        Route::post('/', [PackageController::class, 'store'])->name('store');
        Route::put('/{package}', [PackageController::class, 'update'])->name('update');
        Route::delete('/{package}', [PackageController::class, 'destroy'])->name('destroy');
        Route::post('/{package}/toggle', [PackageController::class, 'toggleStatus'])->name('toggle');
        Route::post('/sync-profiles', [PackageController::class, 'syncProfiles'])->name('sync-profiles');
    });

    // Vouchers
    Route::middleware('role:super_admin,cashier,accountant')->prefix('vouchers')->name('vouchers.')->group(function () {
        Route::get('/', [VoucherController::class, 'index'])->name('index');
        Route::get('/export', [ExportController::class, 'vouchersCsv'])->name('export');
        Route::get('/batches', [VoucherController::class, 'batches'])->name('batches');
        Route::post('/batches', [VoucherController::class, 'generateBatch'])->middleware('role:super_admin')->name('batches.store');
        Route::post('/free', [VoucherController::class, 'generateFree'])->middleware('role:super_admin')->name('free.store');
        Route::delete('/purge-all', [VoucherController::class, 'purgeAll'])->middleware('role:super_admin')->name('purge-all');
        Route::delete('/batches/{batch}', [VoucherController::class, 'destroyBatch'])->middleware('role:super_admin')->name('batch.destroy');
        Route::get('/batches/{batch}', [VoucherController::class, 'showBatch'])->name('batch.show');
        Route::get('/batches/{batch}/print', [VoucherController::class, 'printBatch'])->name('batch.print');
        Route::post('/{voucher}/void', [VoucherController::class, 'voidVoucher'])->middleware('role:super_admin')->name('void');
    });

    // Finance
    Route::middleware('role:super_admin,accountant,cashier')->prefix('finance')->name('finance.')->group(function () {
        Route::get('/payments', [FinanceController::class, 'payments'])->name('payments');
        Route::get('/payments/export', [ExportController::class, 'paymentsCsv'])->name('payments.export');
        Route::get('/bank-transfers', [FinanceController::class, 'bankTransfers'])->name('bank-transfers');
        Route::post('/bank-transfers/{transfer}/verify', [FinanceController::class, 'verifyTransfer'])->middleware('role:super_admin,accountant')->name('bank-transfers.verify');
        Route::post('/bank-transfers/{transfer}/reject', [FinanceController::class, 'rejectTransfer'])->middleware('role:super_admin,accountant')->name('bank-transfers.reject');
        Route::get('/expenses', [FinanceController::class, 'expenses'])->middleware('role:super_admin,accountant')->name('expenses');
        Route::post('/expenses', [FinanceController::class, 'storeExpense'])->middleware('role:super_admin,accountant')->name('expenses.store');
        Route::get('/cash-registers', [FinanceController::class, 'cashRegisters'])->middleware('role:super_admin,accountant')->name('cash-registers');
    });

    // Operations & System
    Route::get('/customers', [OperationsController::class, 'customers'])->middleware('role:super_admin,support_agent,cashier,accountant')->name('customers');
    Route::get('/customers/{customer}', [OperationsController::class, 'showCustomer'])->middleware('role:super_admin,support_agent,cashier,accountant')->name('customers.show');
    Route::post('/customers/{customer}', [OperationsController::class, 'updateCustomerNotes'])->middleware('role:super_admin,support_agent')->name('customers.update');
    Route::post('/customers', [OperationsController::class, 'storeCustomer'])->middleware('role:super_admin,support_agent,cashier')->name('customers.store');
    Route::get('/resellers', [OperationsController::class, 'resellers'])->middleware('role:super_admin,accountant')->name('resellers');
    Route::get('/reports', [OperationsController::class, 'reports'])->middleware('role:super_admin,accountant')->name('reports');
    Route::get('/audit-logs', [OperationsController::class, 'auditLogs'])->middleware('role:super_admin')->name('audit-logs');
    Route::get('/sync', [OperationsController::class, 'sync'])->middleware('role:super_admin,network_admin')->name('sync');
    Route::get('/backups', [BackupController::class, 'index'])->middleware('role:super_admin')->name('backups');
    Route::post('/backups', [BackupController::class, 'create'])->middleware('role:super_admin')->name('backups.create');
    Route::post('/backups/router-export', [BackupController::class, 'routerExport'])->middleware('role:super_admin')->name('backups.router-export');
    Route::get('/backups/{id}/download', [BackupController::class, 'download'])->middleware('role:super_admin')->name('backups.download');
});
