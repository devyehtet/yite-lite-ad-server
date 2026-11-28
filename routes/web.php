<?php

use App\Http\Controllers\Admin\AdController;
use App\Http\Controllers\Admin\LoginController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [LoginController::class, 'login'])->middleware('throttle:admin-login');
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');

    Route::middleware('admin')->group(function () {
        Route::redirect('/', '/admin/ads');
        Route::patch('ads/{ad}/toggle', [AdController::class, 'toggle'])->name('ads.toggle');
        Route::resource('ads', AdController::class);
    });
});
