<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Route::get('/api', function () {
//     Route::get('/auth/v1', function () {
//         Route::get('/register', [AuthenticationController::class, 'register'])->name('register');
//         // return view('welcome');
//     });
// });

// Route::name('/api')->prefix('/api')->group(function () {
//     Route::name('/auth')->prefix('/auth')->group(function () {
//         Route::post('/register', [AuthenticationController::class, 'register'])->name('register');
//         Route::post('/login', [AuthenticationController::class, 'login'])->name('login');
//         Route::post('/logout', [AuthenticationController::class, 'logout'])->name('logout');
//     });
// });

