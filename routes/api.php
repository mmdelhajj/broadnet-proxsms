<?php

use App\Http\Controllers\Api\V1;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 — token-authenticated customer API (Laravel Sanctum)
|--------------------------------------------------------------------------
| Create a token in the customer portal (Developers → API tokens) and send it
| as: Authorization: Bearer <token>
*/

Route::prefix('v1')->middleware('throttle:api')->group(function () {
    Route::get('/ping', fn () => response()->json([
        'ok' => true, 'app' => config('app.name'), 'time' => now()->toIso8601String(),
    ]));

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [V1\AccountController::class, 'me']);
        Route::get('/balance', [V1\AccountController::class, 'balance']);

        Route::post('/sms/send', [V1\SmsController::class, 'send']);

        Route::get('/messages', [V1\MessageController::class, 'index']);
        Route::get('/messages/{message}', [V1\MessageController::class, 'show']);

        Route::get('/contacts', [V1\ContactApiController::class, 'index']);
        Route::post('/contacts', [V1\ContactApiController::class, 'store']);

        Route::post('/otp/send', [V1\OtpController::class, 'send']);
        Route::post('/otp/verify', [V1\OtpController::class, 'verify']);
    });
});
