<?php

// M2-1 Machine application, approval and online payment · owner: Member 2 · Mehbub
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Applications\Http\Controllers\AccountApplicationController;
use App\Modules\Applications\Http\Controllers\AdminApprovalController;
use App\Modules\Applications\Http\Controllers\AdminCompanyReviewController;
use App\Modules\Applications\Http\Controllers\AdminPaymentController;
use App\Modules\Applications\Http\Controllers\CompanyPaymentController;
use App\Modules\Applications\Http\Controllers\PaymentCallbackController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::admin(function () {
    Route::post('/approvals/companies/{company}/{action}', AdminCompanyReviewController::class)->whereIn('action', ['approve', 'reject', 'suspend'])->name('companies.review');
    Route::get('/approvals', [AdminApprovalController::class, 'index'])->name('approvals.index');
    Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
});

Areas::company(function () {
    Route::get('/payments', [CompanyPaymentController::class, 'index'])->name('payments.index');
});

Areas::account(function () {
    Route::get('/applications', [AccountApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/create', [AccountApplicationController::class, 'create'])->name('applications.create');
});

// Public routes (no login)
Route::match(['get', 'post'], '/pay/success', [PaymentCallbackController::class, 'success'])->name('pay.success');
Route::match(['get', 'post'], '/pay/fail', [PaymentCallbackController::class, 'fail'])->name('pay.fail');
Route::match(['get', 'post'], '/pay/cancel', [PaymentCallbackController::class, 'cancel'])->name('pay.cancel');
Route::post('/pay/ipn', [PaymentCallbackController::class, 'ipn'])->name('pay.ipn');
