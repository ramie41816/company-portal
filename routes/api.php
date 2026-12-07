<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ServiceApiController;
use App\Http\Controllers\Api\InquiryApiController;

Route::prefix('v1')->group(function () {
    // Public Services Fetching (Read-Only)
    Route::get('/services', [ServiceApiController::class, 'index']);

    // Protected Inquiry Submission. The "inquiries" rate limiter (AppServiceProvider)
    // counts each website visitor separately, using EnsureApiKeyIsValid::clientIp().
    Route::middleware(['api.key', 'throttle:inquiries'])->group(function () {
        Route::post('/inquiries', [InquiryApiController::class, 'store']);
    });
});
