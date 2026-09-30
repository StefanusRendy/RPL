<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});


// 1. Route ke Halaman Register (yang tadi dibuat)
Route::get('/register', function () {
    return view('register');
});

// 2. Route ke Dashboard Operator Sagan
Route::get('/operator/dashboard', function () {
    return view('dashboard');
});

// 3. Redirect halaman utama (/) langsung ke Dashboard Operator
Route::get('/', function () {
    return redirect('/operator/dashboard');
});


Route::get('/register', function () {
    return view('register');
});
