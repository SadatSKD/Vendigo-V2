<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Route;

/**
 * The one place that defines who may enter each area of the app.
 * Feature route files call these instead of repeating middleware, so access rules cannot drift:
 *
 *   Areas::company(function () {
 *       Route::get('/machines', [CompanyMachineController::class, 'index'])->name('machines.index');
 *   });   // => GET /company/machines, route name company.machines.index
 */
class Areas
{
    public static function admin(Closure $routes): void
    {
        Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group($routes);
    }

    /** Approved companies only; a pending company is held on /company/pending. */
    public static function company(Closure $routes): void
    {
        Route::middleware(['auth', 'role:replenisher', 'approved'])->prefix('company')->name('company.')->group($routes);
    }

    public static function operator(Closure $routes): void
    {
        Route::middleware(['auth', 'role:operator', 'approved'])->prefix('operator')->name('operator.')->group($routes);
    }

    /** Signed-in regular users (people who find machines, report faults and apply). */
    public static function account(Closure $routes): void
    {
        Route::middleware(['auth', 'role:user'])->prefix('account')->name('account.')->group($routes);
    }

    /** Any signed-in role. */
    public static function auth(Closure $routes): void
    {
        Route::middleware('auth')->group($routes);
    }
}
