<?php

use App\Http\Controllers\ProfileController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Route Dashboard (Auto-login User Dummy untuk Uji Coba UI Frontend)
Route::get('/dashboard', function () {
    // Cari user pertama di database, kalau belum ada otomatis buat user dummy
    $user = User::first() ?? User::factory()->create([
        'name' => 'Pengemudi EV',
        'email' => 'driver@evchargehub.com',
    ]);
    
    // Login-kan otomatis
    Auth::login($user);

    return view('dashboard');
})->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';