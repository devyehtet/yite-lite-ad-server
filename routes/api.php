<?php

use App\Http\Controllers\Api\AdFeedController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('ads', [AdFeedController::class, 'index'])->middleware('throttle:ad-feed');
    Route::post('events', [AdFeedController::class, 'event'])->middleware('throttle:ad-events');
    Route::match(['get', 'post'], 'lead', [AdFeedController::class, 'lead'])->middleware('throttle:ad-leads')->name('api.lead');
});
