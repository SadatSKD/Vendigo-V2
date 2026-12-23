<?php

use App\Modules\Restock\Http\Controllers\OperatorTaskController as OperatorTasks;
use App\Modules\Restock\Http\Controllers\RestockNoticeController;
use App\Modules\Restock\Http\Controllers\TaskManagementController as Tasks;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

$managerRoutes = function () {
    Route::get('/restock', [Tasks::class, 'index'])->name('restock.index');
    Route::post('/restock/generate', [Tasks::class, 'generate'])->name('restock.generate');
    Route::post('/restock', [Tasks::class, 'store'])->name('restock.store');
    Route::get('/restock/{task}', [Tasks::class, 'show'])->name('restock.show');
    Route::post('/restock/{task}/edit', [Tasks::class, 'edit'])->name('restock.edit');
    Route::post('/restock/{task}/assign', [Tasks::class, 'assign'])->name('restock.assign');
    Route::post('/restock/{task}/start', [Tasks::class, 'start'])->name('restock.start');
    Route::post('/restock/{task}/complete', [Tasks::class, 'complete'])->name('restock.complete');
    Route::post('/restock/{task}/cancel', [Tasks::class, 'cancel'])->name('restock.cancel');
};
Areas::admin($managerRoutes);
Areas::company($managerRoutes);
Areas::operator(function () {
    Route::get('/tasks', [OperatorTasks::class, 'index'])->name('tasks.index');
    Route::get('/tasks/{task}', [OperatorTasks::class, 'show'])->name('tasks.show');
    Route::post('/tasks/{task}/items/{item}/collect', [OperatorTasks::class, 'collect'])->name('tasks.collect');
    Route::post('/tasks/{task}/collect-all', [OperatorTasks::class, 'collectAll'])->name('tasks.collect_all');
    Route::post('/tasks/{task}/start', [Tasks::class, 'start'])->name('tasks.start');
    Route::post('/tasks/{task}/complete', [Tasks::class, 'complete'])->name('tasks.complete');
});
// "Restock notice" button on a company machine: creates a task with suggested quantities and hands it to the operator live.
Areas::company(function () {
    Route::post('/machines/{machine}/restock-notice', [RestockNoticeController::class, 'store'])->name('restock.notice');
});
