<?php

use App\Http\Controllers\Api\V1\ApplicationController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\EmployerController;
use App\Http\Controllers\Api\V1\JobController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ServiceController;
use App\Http\Controllers\Api\V1\WorkerController;
use App\Models\Role;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function () {
    // Public auth endpoints
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->middleware('throttle:login');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    });

    // Public catalog endpoints
    Route::get('jobs', [JobController::class, 'index']);
    Route::get('jobs/{job}', [JobController::class, 'show']);
    Route::get('employers', [EmployerController::class, 'index']);
    Route::get('employers/{employer}', [EmployerController::class, 'show']);
    Route::get('workers', [WorkerController::class, 'index']);
    Route::get('workers/{worker}', [WorkerController::class, 'show']);
    Route::get('services/categories', [ServiceController::class, 'categories']);
    Route::get('services/categories/{category}', [ServiceController::class, 'showCategory']);

    // Payment gateway webhook (verified via HMAC signature)
    Route::post('payments/webhooks/razorpay', [PaymentController::class, 'razorpayWebhook']);

    // Protected API routes
    Route::middleware(['auth:sanctum', 'active.user'])->group(function () {
        Route::prefix('auth')->group(function () {
            Route::get('me', [AuthController::class, 'me']);
            Route::post('logout', [AuthController::class, 'logout']);
        });

        // Recruitment endpoints
        Route::post('jobs', [JobController::class, 'store'])->middleware('role:' . Role::EMPLOYER . ',' . Role::SUPER_ADMIN);
        Route::patch('jobs/{job}', [JobController::class, 'update'])->middleware('role:' . Role::EMPLOYER . ',' . Role::SUPER_ADMIN);

        Route::get('applications', [ApplicationController::class, 'index']);
        Route::post('jobs/{job}/apply', [ApplicationController::class, 'store'])->middleware('role:' . Role::JOB_SEEKER);
        Route::patch('applications/{application}/status', [ApplicationController::class, 'updateStatus'])
            ->middleware('role:' . Role::EMPLOYER . ',' . Role::SUPER_ADMIN);

        Route::get('employers/me/profile', [EmployerController::class, 'profile'])->middleware('role:' . Role::EMPLOYER);

        // Worker endpoints
        Route::patch('workers/me/availability', [WorkerController::class, 'updateAvailability'])->middleware('role:' . Role::WORKER);

        // Bookings endpoints
        Route::get('bookings', [BookingController::class, 'index']);
        Route::post('bookings', [BookingController::class, 'store'])->middleware('role:' . Role::CUSTOMER);
        Route::get('bookings/{booking}', [BookingController::class, 'show']);
        Route::post('bookings/{booking}/assign', [BookingController::class, 'assign'])->middleware('role:' . Role::SUPER_ADMIN);
        Route::post('bookings/{booking}/respond', [BookingController::class, 'respond'])->middleware('role:' . Role::WORKER);
        Route::patch('bookings/{booking}/status', [BookingController::class, 'updateStatus'])
            ->middleware('role:' . Role::WORKER . ',' . Role::SUPER_ADMIN);

        // Customer endpoints
        Route::get('customers/me/profile', [CustomerController::class, 'profile'])->middleware('role:' . Role::CUSTOMER);
        Route::get('customers/me/bookings', [CustomerController::class, 'bookings'])->middleware('role:' . Role::CUSTOMER);

        // Notifications endpoints
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markRead']);
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead']);

        // Payments endpoints
        Route::get('payments', [PaymentController::class, 'index']);
        Route::get('payments/{payment}', [PaymentController::class, 'show']);
        Route::post('payments/{payment}/verify-razorpay', [PaymentController::class, 'verifyRazorpay']);
    });
});
