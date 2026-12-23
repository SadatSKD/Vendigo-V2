<?php

// M4-1 Product catalog and slot setup · owner: Member 4 · Sadman
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Catalog\Http\Controllers\AdminCatalogController;
use App\Modules\Catalog\Http\Controllers\CompanyProductController;
use App\Modules\Catalog\Http\Controllers\CompanySlotController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::admin(function () {
    Route::get('/catalog', [AdminCatalogController::class, 'index'])->name('catalog.index');
});

Areas::company(function () {
    Route::get('/products', [CompanyProductController::class, 'index'])->name('products.index');
    Route::post('/products', [CompanyProductController::class, 'store'])->name('products.store');
    Route::patch('/products/{product}', [CompanyProductController::class, 'update'])->whereNumber('product')->name('products.update');
    Route::get('/machines/{machine}/slots', [CompanySlotController::class, 'index'])->name('slots.index');
    Route::post('/machines/{machine}/slots', [CompanySlotController::class, 'store'])->name('slots.store');
    Route::patch('/machines/{machine}/slots/{slot}', [CompanySlotController::class, 'update'])->whereNumber('slot')->name('slots.update');
});
