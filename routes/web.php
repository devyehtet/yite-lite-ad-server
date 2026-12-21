<?php

use App\Http\Controllers\Admin\AdController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('thank-you', [HomeController::class, 'thanks'])->name('thanks');
Route::post('api/contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');
Route::view('privacy', 'privacy')->name('privacy');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [LoginController::class, 'login'])->middleware('throttle:admin-login');
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');

    Route::middleware('admin')->group(function () {
        Route::redirect('/', '/admin/ads');
        Route::patch('ads/{ad}/toggle', [AdController::class, 'toggle'])->name('ads.toggle');
        Route::resource('ads', AdController::class);
        Route::get('clients', [ClientController::class, 'index'])->name('clients.index');
        Route::put('clients/{client}', [ClientController::class, 'update'])->name('clients.update');
        Route::get('reports/export', [ClientController::class, 'export'])->name('reports.export');
    });

    Route::middleware('admin:owner')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('settings/recaptcha', [SettingController::class, 'updateRecaptcha'])->name('settings.recaptcha');
        Route::put('settings/resend', [SettingController::class, 'updateResend'])->name('settings.resend');
        Route::post('settings/recipients', [SettingController::class, 'storeRecipient'])->name('settings.recipients.store');
        Route::delete('settings/recipients/{recipient}', [SettingController::class, 'destroyRecipient'])->name('settings.recipients.destroy');
    });
});
