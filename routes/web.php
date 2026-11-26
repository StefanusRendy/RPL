<?php

use Illuminate\Support\Facades\Route;

// Halaman utama / Landing page sebelum login
Route::get('/', function () {
    return view('welcome');
});

Route::redirect('/dashboard', '/pengemudi/dashboard')
    ->middleware('auth')
    ->name('dashboard');

// Memuat rute autentikasi bawaan (login, register, dll)
require __DIR__.'/auth.php';