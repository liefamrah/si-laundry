<?php

use App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Customer;
use App\Http\Controllers\Api\Owner;
use App\Http\Controllers\Api\PackageController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/packages', [PackageController::class, 'index']);

    Route::middleware('role:owner')->prefix('owner')->group(function () {
        Route::get('/dashboard', [Owner\DashboardController::class, 'index']);
        Route::apiResource('packages', Owner\PackageController::class);
        Route::apiResource('staff', Owner\StaffController::class)->except(['show']);
        Route::get('/orders', [Owner\OrderController::class, 'index']);
        Route::get('/reports', [Owner\ReportController::class, 'index']);
    });

    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', [Admin\DashboardController::class, 'index']);
        Route::apiResource('customers', Admin\CustomerController::class)->except(['destroy']);
        Route::get('/orders', [Admin\OrderController::class, 'index']);
        Route::post('/orders', [Admin\OrderController::class, 'store']);
        Route::get('/orders/{order}', [Admin\OrderController::class, 'show']);
        Route::patch('/orders/{order}/status', [Admin\OrderController::class, 'updateStatus']);
        Route::post('/orders/{order}/payments', [Admin\PaymentController::class, 'store']);
    });

    Route::middleware('role:customer')->prefix('customer')->group(function () {
        Route::get('/dashboard', [Customer\DashboardController::class, 'index']);
        Route::get('/orders', [Customer\OrderController::class, 'index']);
        Route::get('/orders/{order}', [Customer\OrderController::class, 'show']);
        Route::get('/profile', [Customer\ProfileController::class, 'show']);
        Route::put('/profile', [Customer\ProfileController::class, 'update']);
    });
});
