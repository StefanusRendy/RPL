<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    $dashboardRoute = match (request()->user()->peran) {
        'admin' => 'admin.dashboard',
        'operator' => 'operator.dashboard',
        default => 'pengemudi.dashboard',
    };

    return redirect()->to(route($dashboardRoute, absolute: false));
})->middleware('auth')->name('dashboard');

require __DIR__.'/auth.php';
