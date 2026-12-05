<?php

use App\Http\Controllers\Operator\ChargerController;
use App\Http\Controllers\Operator\DashboardController;
use App\Http\Controllers\Operator\LocationController;
use App\Http\Controllers\Operator\ReportController;
use App\Http\Controllers\Operator\SupportInboxController;
use App\Http\Controllers\Operator\TariffController;
use App\Http\Controllers\Pengemudi\NotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:operator'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('operator.dashboard');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->name('operator.notifications.read');

    Route::get('/lokasi', [LocationController::class, 'index'])->name('operator.locations.index');
    Route::get('/lokasi/tambah', [LocationController::class, 'create'])->name('operator.locations.create');
    Route::post('/lokasi', [LocationController::class, 'store'])->name('operator.locations.store');
    Route::get('/lokasi/{location}/ubah', [LocationController::class, 'edit'])->name('operator.locations.edit');
    Route::put('/lokasi/{location}', [LocationController::class, 'update'])->name('operator.locations.update');

    Route::get('/charger', [ChargerController::class, 'index'])->name('operator.chargers.index');
    Route::get('/charger/tambah', [ChargerController::class, 'create'])->name('operator.chargers.create');
    Route::post('/charger', [ChargerController::class, 'store'])->name('operator.chargers.store');
    Route::get('/charger/{charger}/ubah', [ChargerController::class, 'edit'])->name('operator.chargers.edit');
    Route::put('/charger/{charger}', [ChargerController::class, 'update'])->name('operator.chargers.update');

    Route::get('/tarif', [TariffController::class, 'index'])->name('operator.tariffs.index');
    Route::get('/tarif/tambah', [TariffController::class, 'create'])->name('operator.tariffs.create');
    Route::post('/tarif', [TariffController::class, 'store'])->name('operator.tariffs.store');
    Route::get('/tarif/{tariff}/ubah', [TariffController::class, 'edit'])->name('operator.tariffs.edit');
    Route::put('/tarif/{tariff}', [TariffController::class, 'update'])->name('operator.tariffs.update');

    Route::get('/laporan', [ReportController::class, 'index'])->name('operator.reports.index');
    Route::get('/laporan/export', [ReportController::class, 'export'])->name('operator.reports.export');

    Route::get('/bantuan', [SupportInboxController::class, 'index'])
        ->name('operator.support.index');
    Route::get('/bantuan/{conversation}', [SupportInboxController::class, 'show'])
        ->name('operator.support.show');
    Route::post('/bantuan/{conversation}/pesan', [SupportInboxController::class, 'reply'])
        ->name('operator.support.reply');
    Route::patch('/bantuan/{conversation}/status', [SupportInboxController::class, 'updateStatus'])
        ->name('operator.support.status');
});
