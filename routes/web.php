<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\CarController as AdminCarController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Agent\DashboardController as AgentDashboardController;
use App\Http\Controllers\BankTransferController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CarCatalogController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SoapController;
use App\Http\Controllers\TelegramController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/lang/{locale}', [LanguageController::class, 'switch'])->name('lang.switch');

// "Our Fleet": browse / search / filter cars and car details (guests too).
Route::get('/cars', [CarCatalogController::class, 'index'])->name('cars.index');
Route::get('/cars/{car}', [CarCatalogController::class, 'show'])->name('cars.show');

// SOAP 1.1 web service: GET = WSDL, POST = SOAP envelope (CSRF excluded in bootstrap/app.php).
Route::get('/soap', [SoapController::class, 'wsdl'])->name('soap.wsdl');
Route::post('/soap', [SoapController::class, 'handle'])->name('soap.handle');

// Laravel UI: login, register, logout, password reset.
Auth::routes();

/*
|--------------------------------------------------------------------------
| Authenticated routes (any role)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Bookings: customers see/cancel only their own (BookingPolicy), staff see all.
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');

    // Customer reports a bank transfer (saved as pending; BookingPolicy::pay).
    Route::post('/bookings/{booking}/transfer', [BankTransferController::class, 'store'])->name('bookings.transfer');

    // Bonus feature: connect / disconnect the user's Telegram account.
    Route::post('/telegram/link', [TelegramController::class, 'link'])->name('telegram.link');
    Route::post('/telegram/unlink', [TelegramController::class, 'unlink'])->name('telegram.unlink');
});

/*
|--------------------------------------------------------------------------
| Staff (admin + agent): booking workflow, payments, maintenance
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin,agent'])->group(function () {
    Route::patch('/bookings/{booking}/confirm', [BookingController::class, 'confirm'])->name('bookings.confirm');
    Route::patch('/bookings/{booking}/reject', [BookingController::class, 'reject'])->name('bookings.reject');
    Route::patch('/bookings/{booking}/pickup', [BookingController::class, 'pickup'])->name('bookings.pickup');
    Route::patch('/bookings/{booking}/return', [BookingController::class, 'return'])->name('bookings.return');

    Route::patch('/payments/{payment}/verify', [PaymentController::class, 'verify'])->name('payments.verify');
    Route::patch('/payments/{payment}/reject', [PaymentController::class, 'reject'])->name('payments.reject');
    Route::resource('payments', PaymentController::class)->except(['show', 'destroy']);

    Route::patch('/maintenances/{maintenance}/complete', [MaintenanceController::class, 'complete'])->name('maintenances.complete');
    Route::resource('maintenances', MaintenanceController::class)->except(['show', 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Role-protected route groups [Course: Lecture 06]
| A user with the wrong role gets 403 from RoleMiddleware.
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Cars: resource routes + restore for soft-deleted cars.
    Route::patch('/cars/{car}/restore', [AdminCarController::class, 'restore'])->name('cars.restore')->withTrashed();
    Route::resource('cars', AdminCarController::class)->except('show');

    Route::resource('categories', CategoryController::class)->except('show');
    Route::resource('users', UserController::class)->except('show');

    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
});

Route::middleware(['auth', 'role:agent'])->prefix('agent')->name('agent.')->group(function () {
    Route::get('/dashboard', [AgentDashboardController::class, 'index'])->name('dashboard');
});

Route::middleware(['auth', 'role:customer'])->prefix('customer')->name('customer.')->group(function () {
    Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');
});
