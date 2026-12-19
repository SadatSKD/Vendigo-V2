<?php

// M1-4 Company and operator management · owner: Member 1 · Eeshan
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Company\Http\Controllers\AdminCompanyController;
use App\Modules\Company\Http\Controllers\CompanyOperatorController;
use App\Modules\Company\Http\Controllers\CompanyProfileController;
use App\Modules\Company\Http\Controllers\CompanyRegistrationController;
use App\Modules\Company\Http\Controllers\OperatorSetupController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::admin(function () {
    Route::get('/companies', [AdminCompanyController::class, 'index'])->name('companies.index');
});

Areas::company(function () {
    Route::get('/operators', [CompanyOperatorController::class, 'index'])->name('operators.index');
    Route::post('/operators', [CompanyOperatorController::class, 'store'])->name('operators.store');
    Route::post('/operators/{operator}/resend', [CompanyOperatorController::class, 'resend'])->name('operators.resend');
    Route::post('/operators/{operator}/toggle', [CompanyOperatorController::class, 'toggle'])->name('operators.toggle');
    Route::post('/operators/{operator}/machines', [CompanyOperatorController::class, 'assign'])->name('operators.assign');
    Route::get('/profile', [CompanyProfileController::class, 'edit'])->name('profile.edit');
});

// Public routes (no login)
Route::get('/register/distributor', [CompanyRegistrationController::class, 'create'])->name('register.distributor');
Route::get('/operator/setup/{token}', [OperatorSetupController::class, 'show'])->name('operator.setup');
