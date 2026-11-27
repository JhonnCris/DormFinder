<?php

use App\Http\Controllers\Api\AdminDashboardController;
use App\Http\Controllers\Api\AdminListingController;
use App\Http\Controllers\Api\AdminReportController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\InquiryController;
use App\Http\Controllers\Api\ListingController;
use App\Http\Controllers\Api\MetaController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\SuggestionController;
use Illuminate\Support\Facades\Route;

// ---- Public ----
Route::get('/listings', [ListingController::class, 'index']);
Route::get('/listings/{listing}', [ListingController::class, 'show'])->whereNumber('listing');
// Guests can send inquiries too (throttled, with a honeypot field).
Route::post('/listings/{listing}/inquiries', [InquiryController::class, 'store'])
    ->whereNumber('listing')->middleware('throttle:5,1');
Route::get('/amenities', [MetaController::class, 'amenities']);
Route::get('/schools', [MetaController::class, 'schools']);

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});

// ---- Signed-in users ----
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::patch('/me/password', [AuthController::class, 'changePassword'])->middleware('throttle:10,1');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])->middleware('throttle:3,1');

    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::post('/listings/{listing}/favorite', [FavoriteController::class, 'toggle'])->whereNumber('listing');
    Route::post('/listings/{listing}/reviews', [ReviewController::class, 'store'])->whereNumber('listing')->middleware('throttle:20,1');
    Route::post('/listings/{listing}/suggestions', [SuggestionController::class, 'store'])->whereNumber('listing')->middleware('throttle:10,1');
    Route::post('/listings/{listing}/reports', [ReportController::class, 'store'])->whereNumber('listing')->middleware('throttle:10,1');

    // ---- Owners & admins ----
    Route::middleware('role:owner,admin')->group(function () {
        Route::get('/my/listings', [ListingController::class, 'mine']);
        Route::get('/my/inquiries', [InquiryController::class, 'index']);
        Route::patch('/inquiries/{inquiry}/status', [InquiryController::class, 'updateStatus'])->whereNumber('inquiry');
        Route::post('/listings/{listing}/confirm-price', [ListingController::class, 'confirmPrice'])->whereNumber('listing');
        Route::post('/listings', [ListingController::class, 'store'])->middleware('verified.email');
        // POST (not PUT) so multipart photo uploads work; the frontend also sends _method=PUT.
        Route::match(['put', 'post'], '/listings/{listing}', [ListingController::class, 'update'])->whereNumber('listing')->middleware('verified.email');
        Route::delete('/listings/{listing}', [ListingController::class, 'destroy'])->whereNumber('listing');
    });

    // ---- Admins ----
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/overview', [AdminDashboardController::class, 'overview']);
        Route::get('/activity', [AdminDashboardController::class, 'activity']);
        Route::get('/listings', [AdminListingController::class, 'index']);
        Route::patch('/listings/{listing}/status', [AdminListingController::class, 'updateStatus'])->whereNumber('listing');
        Route::patch('/listings/{listing}/verify', [AdminListingController::class, 'verify'])->whereNumber('listing');
        Route::get('/suggestions', [SuggestionController::class, 'index']);
        Route::post('/suggestions/{suggestion}/approve', [SuggestionController::class, 'approve'])->whereNumber('suggestion');
        Route::post('/suggestions/{suggestion}/reject', [SuggestionController::class, 'reject'])->whereNumber('suggestion');
        Route::get('/reports', [AdminReportController::class, 'index']);
        Route::patch('/reports/{report}', [AdminReportController::class, 'update'])->whereNumber('report');
        Route::post('/reports/{report}/approve-claim', [AdminReportController::class, 'approveClaim'])->whereNumber('report');
    });
});
