<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\BookingController;

Route::get('/', function () {
    return view('welcome');
});

// API Маршруты для охотничьих туров
Route::prefix('api')->group(function () {
    Route::get('guides', [GuideController::class, 'index']);
    Route::post('bookings', [BookingController::class, 'store']);
});
