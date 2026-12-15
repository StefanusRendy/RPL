<?php

use App\Http\Controllers\Pengemudi\ChargingSessionController;
use App\Http\Controllers\Pengemudi\DashboardController;
use App\Http\Controllers\Pengemudi\DemoPaymentController;
use App\Http\Controllers\Pengemudi\NotificationController;
use App\Http\Controllers\Pengemudi\SupportChatController;
use App\Http\Controllers\Pengemudi\VehicleController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:pengemudi'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('pengemudi.dashboard');

    Route::post('/charging/sessions', [ChargingSessionController::class, 'start'])
        ->name('pengemudi.charging.start');
    Route::get('/charging/sessions/{session}/progress', [ChargingSessionController::class, 'progress'])
        ->name('pengemudi.charging.progress');
    Route::post('/charging/sessions/{session}/stop', [ChargingSessionController::class, 'stop'])
        ->name('pengemudi.charging.stop');

    Route::post('/charging/finish', [DemoPaymentController::class, 'finishCharging'])
        ->name('pengemudi.charging.finish');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->name('pengemudi.notifications.read');

    Route::get('/payment', [DemoPaymentController::class, 'checkout'])
        ->name('pengemudi.payment');

    Route::post('/payment/complete', [DemoPaymentController::class, 'complete'])
        ->name('pengemudi.payment.complete');

    Route::get('/riwayat', [DemoPaymentController::class, 'history'])
        ->name('pengemudi.riwayat');

    Route::get('/bantuan', [SupportChatController::class, 'index'])
        ->name('pengemudi.support.index');
    Route::post('/bantuan', [SupportChatController::class, 'store'])
        ->name('pengemudi.support.store');
    Route::get('/bantuan/{conversation}', [SupportChatController::class, 'show'])
        ->name('pengemudi.support.show');
    Route::post('/bantuan/{conversation}/pesan', [SupportChatController::class, 'reply'])
        ->name('pengemudi.support.reply');

    Route::get('/kendaraan', [VehicleController::class, 'edit'])
        ->name('pengemudi.vehicle.edit');
    Route::put('/kendaraan', [VehicleController::class, 'update'])
        ->name('pengemudi.vehicle.update');

    Route::get('/profile', fn () => view('Pengemudi.profil', [
        'user' => auth()->user(),
    ]))->name('pengemudi.profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])->name('pengemudi.profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('pengemudi.profile.destroy');
});
