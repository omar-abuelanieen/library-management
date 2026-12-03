<?php
// routes/api.php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\LocaleController;

use App\Http\Controllers\StaffController;

use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('2fa/verify', [AuthController::class, 'verifyTwoFactor'])->middleware('throttle:two-factor-verify');
Route::post('2fa/resend', [AuthController::class, 'resendTwoFactor'])->middleware('throttle:two-factor-resend');
    Route::post('forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:password-forgot');
    Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:password-reset');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});
Route::middleware('auth:sanctum')->prefix('staff')->group(function () {
    Route::post('/', [StaffController::class, 'store']);
    Route::delete('{staff}', [StaffController::class, 'destroy']);
});


Route::middleware('auth:sanctum')->prefix('me')->group(function () {
    Route::put('locale', [LocaleController::class, 'update']);
    Route::delete('locale', [LocaleController::class, 'destroy']);
});
