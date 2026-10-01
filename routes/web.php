<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\UserController;

Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

// Route Manajemen User (FR-11)
Route::post('/admin/users', [UserController::class, 'store'])->name('admin.users.store');
Route::delete('/admin/users/{id}', [UserController::class, 'destroy'])->name('admin.users.destroy');