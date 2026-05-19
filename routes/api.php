<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthenticationController;
use App\Http\Controllers\ReportController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/


Route::middleware(['api'])->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthenticationController::class, 'register'])->name('auth.register');
        Route::post('login', [AuthenticationController::class, 'login'])->name('auth.login');
        Route::post('logout', [AuthenticationController::class, 'logout'])->name('auth.logout');
    });

    Route::prefix('report')->group(function () {
        Route::post('create', [ReportController::class, 'create'])->name('report.create');
        Route::post('get', [ReportController::class, 'get'])->name('report.get');
        Route::post('update', [ReportController::class, 'update'])->name('report.update');
        Route::post('get-all', [ReportController::class, 'getAll'])->name('report.getall');
    });
});
