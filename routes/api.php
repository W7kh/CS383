<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\CarController;
use App\Http\Controllers\TelegramController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API v1  [Course: Lecture 08]
|--------------------------------------------------------------------------
| Laravel adds the /api prefix automatically, so these routes are /api/v1/...
| Laravel 13 note: routes/api.php does not exist by default; it was created with
| `php artisan install:api`, which also installed Laravel Sanctum.
| All responses are JSON (see ->withExceptions() in bootstrap/app.php).
*/

Route::prefix('v1')->group(function () {

    // Public. Login is throttled: max 6 attempts per minute (protects against password guessing).
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

    Route::get('/cars', [CarController::class, 'index']);
    Route::get('/cars/{car}', [CarController::class, 'show']);
    Route::get('/cars/{car}/availability', [CarController::class, 'availability']);

    // Protected: requires "Authorization: Bearer <token>" from /login.
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/bookings', [BookingController::class, 'store']);
        Route::get('/bookings/{booking}', [BookingController::class, 'show']);
        Route::get('/my-bookings', [BookingController::class, 'myBookings']);
    });
});

// Bonus feature: Telegram sends every bot message here (POST /api/telegram/webhook).
// Protected by the secret header (TELEGRAM_WEBHOOK_SECRET) and throttled.
Route::post('/telegram/webhook', [TelegramController::class, 'webhook'])
    ->middleware('throttle:120,1')
    ->name('telegram.webhook');
