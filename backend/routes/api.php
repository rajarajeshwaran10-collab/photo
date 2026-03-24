<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminBookingController;
use App\Http\Controllers\AdminGalleryController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public Routes
Route::post('/register', [AuthController::class , 'register']);
Route::post('/login', [AuthController::class , 'login']);
Route::get('/gallery', [GalleryController::class , 'index']);
Route::post('/contact', [ContactController::class , 'store']);

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class , 'logout']);
    Route::get('/me', [AuthController::class , 'me']);

    // Dashboards
    Route::get('/admin/stats', [DashboardController::class , 'getAdminStats']);
    Route::get('/user/stats', [DashboardController::class , 'getUserStats']);

    // Dedicated User Action Routes
    Route::prefix('user')->group(function () {
        Route::get('/bookings', [BookingController::class, 'index']);
        Route::get('/payments', [PaymentController::class, 'index']);
        Route::post('/profile', [\App\Http\Controllers\UserController::class, 'updateProfile']);
        Route::put('/password', [\App\Http\Controllers\UserController::class, 'changePassword']);
    });

    // General Bookings & Payments
    Route::post('/bookings', [BookingController::class , 'store']);
    Route::put('/bookings/{id}/cancel', [BookingController::class , 'cancel']);
    Route::post('/payment/create-order', [PaymentController::class, 'createOrder']);
    Route::post('/payment/verify', [PaymentController::class, 'verifyPayment']);

    // Admin Routes
    Route::prefix('admin')->group(function () {
        // Dashboard Stats
        Route::get('/dashboard', [DashboardController::class, 'getAdminStats']);
        
        // Users Management
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::get('/users/{id}', [AdminUserController::class, 'show']);
        Route::put('/users/{id}', [AdminUserController::class, 'update']);
        Route::delete('/users/{id}', [AdminUserController::class, 'destroy']);
        
        // Bookings Management
        Route::get('/bookings', [AdminBookingController::class, 'index']);
        Route::put('/bookings/{id}/approve', [AdminBookingController::class, 'approve']);
        Route::put('/bookings/{id}/reject', [AdminBookingController::class, 'reject']);
        Route::delete('/bookings/{id}', [AdminBookingController::class, 'destroy']);
        
        // Gallery Management
        Route::post('/gallery', [AdminGalleryController::class, 'store']);
        Route::delete('/gallery/{id}', [AdminGalleryController::class, 'destroy']);
        Route::get('/gallery', [AdminGalleryController::class, 'index']); // Optional context list if bypassing public

        // Payments Management
        Route::get('/payments', [\App\Http\Controllers\API\AdminPaymentController::class, 'index']);
    });

    Route::get('/user', function (Request $request) {
            return $request->user();
        }
        );    });
