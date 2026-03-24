<?php

use App\Http\Controllers\AdminBookingController;
use App\Http\Controllers\AdminGalleryController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\API\AdminPaymentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ──────────────────────────────────────────────────────────────
// Public Routes
// ──────────────────────────────────────────────────────────────
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/gallery', [GalleryController::class, 'index']);
Route::post('/contact', [ContactController::class, 'store']);

// ──────────────────────────────────────────────────────────────
// Protected Routes (Sanctum Auth)
// ──────────────────────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // ── User Routes ──
    Route::prefix('user')->group(function () {
        Route::get('/bookings', [BookingController::class, 'index']);
        Route::get('/payments', [PaymentController::class, 'index']);
        Route::get('/stats', [DashboardController::class, 'getUserStats']);
        Route::post('/profile', [UserController::class, 'updateProfile']);
        Route::put('/password', [UserController::class, 'changePassword']);
    });

    // ── Bookings ──
    Route::post('/bookings', [BookingController::class, 'store']);
    Route::put('/bookings/{id}/cancel', [BookingController::class, 'cancel']);

    // ── Payments (Razorpay) ──
    Route::post('/payment/create-order', [PaymentController::class, 'createOrder']);
    Route::post('/payment/verify', [PaymentController::class, 'verifyPayment']);

    // ── Admin Stats (alternate path) ──
    Route::get('/admin/stats', [DashboardController::class, 'getAdminStats']);

    // ── Admin Routes ──
    Route::prefix('admin')->group(function () {

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'getAdminStats']);

        // Users
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::get('/users/{id}', [AdminUserController::class, 'show']);
        Route::put('/users/{id}', [AdminUserController::class, 'update']);
        Route::delete('/users/{id}', [AdminUserController::class, 'destroy']);

        // Bookings
        Route::get('/bookings', [AdminBookingController::class, 'index']);
        Route::put('/bookings/{id}/approve', [AdminBookingController::class, 'approve']);
        Route::put('/bookings/{id}/reject', [AdminBookingController::class, 'reject']);
        Route::put('/bookings/{id}/complete', [AdminBookingController::class, 'complete']);
        Route::delete('/bookings/{id}', [AdminBookingController::class, 'destroy']);

        // Gallery
        Route::get('/gallery', [AdminGalleryController::class, 'index']);
        Route::post('/gallery', [AdminGalleryController::class, 'store']);
        Route::delete('/gallery/{id}', [AdminGalleryController::class, 'destroy']);

        // Payments
        Route::get('/payments', [AdminPaymentController::class, 'index']);
    });

    // Legacy user route
    Route::get('/user', fn (Request $request) => $request->user());
});