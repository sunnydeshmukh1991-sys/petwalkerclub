<?php

use App\Http\Controllers\Api\ApiController as A;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/otp', [A::class, 'sendOtp'])->middleware('throttle:10,1');
    Route::post('/auth/verify', [A::class, 'verifyOtp'])->middleware('throttle:20,1');
    Route::get('/config', [A::class, 'config']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [A::class, 'logout']);
        Route::get('/me', [A::class, 'me']);
        Route::post('/me', [A::class, 'updateMe']);
        Route::post('/fcm-token', [A::class, 'fcm']);
        Route::get('/notifications', [A::class, 'notifications']);

        Route::middleware('role:owner')->prefix('owner')->group(function () {
            Route::get('/pets', [A::class, 'pets']);
            Route::post('/pets', [A::class, 'savePet']);
            Route::post('/pets/{pet}', [A::class, 'savePet']);
            Route::delete('/pets/{pet}', [A::class, 'deletePet']);
            Route::post('/quote', [A::class, 'quote']);
            Route::get('/bookings', [A::class, 'ownerBookings']);
            Route::post('/bookings', [A::class, 'createBooking']);
            Route::get('/bookings/{code}', [A::class, 'ownerBooking_show']);
            Route::get('/bookings/{code}/live', [A::class, 'ownerLive']);
            Route::post('/bookings/{code}/pay', [A::class, 'pay']);
            Route::post('/bookings/{code}/verify-payment', [A::class, 'verifyPayment']);
            Route::post('/bookings/{code}/cancel', [A::class, 'cancel']);
            Route::post('/bookings/{code}/rate', [A::class, 'rate']);
        });

        Route::middleware('role:walker')->prefix('walker')->group(function () {
            Route::get('/profile', [A::class, 'walkerProfile']);
            Route::post('/profile', [A::class, 'saveKyc']);
            Route::get('/home', [A::class, 'walkerHome']);
            Route::post('/online', [A::class, 'online']);
            Route::post('/location', [A::class, 'location']);
            Route::get('/requests', [A::class, 'requests']);
            Route::get('/jobs', [A::class, 'jobs']);
            Route::get('/jobs/{code}', [A::class, 'job']);
            Route::post('/jobs/{code}/rate', [A::class, 'rate']);
            Route::post('/jobs/{code}/{action}', [A::class, 'jobAction'])->whereIn('action', ['accept', 'decline', 'start', 'complete', 'release']);
            Route::get('/earnings', [A::class, 'earnings']);
        });
    });
});
