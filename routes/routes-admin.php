<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OperatorAccountController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SystemSettingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('admin.dashboard');
    Route::get('/reports', [ReportController::class, 'index'])->name('admin.reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('admin.reports.export');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit.index');
    Route::get('/settings', [SystemSettingController::class, 'edit'])->name('admin.settings.edit');
    Route::put('/settings', [SystemSettingController::class, 'update'])->name('admin.settings.update');

    Route::get('/operators', [OperatorAccountController::class, 'index'])->name('admin.operators.index');
    Route::get('/operators/create', [OperatorAccountController::class, 'create'])->name('admin.operators.create');
    Route::post('/operators', [OperatorAccountController::class, 'store'])->name('admin.operators.store');
    Route::get('/operators/{operator}/edit', [OperatorAccountController::class, 'edit'])->name('admin.operators.edit');
    Route::put('/operators/{operator}', [OperatorAccountController::class, 'update'])->name('admin.operators.update');
    Route::delete('/operators/{operator}', [OperatorAccountController::class, 'destroy'])->name('admin.operators.destroy');
});
