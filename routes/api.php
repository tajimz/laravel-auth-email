<?php

use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/*Use header, 
 Accept: application/json to get json response*/

Route::post('/register', [UserController::class, 'register'])->middleware('throttle:4,1'); 


//Route for Log In, Returns sanctum token
Route::post('/login', [UserController::class, 'login'])->middleware('throttle:4,1');
//Route for log out, revokes sanctum token
Route::post('/logout', [UserController::class, 'logout'])->middleware(['auth:sanctum', 'throttle:5,1']);

//Route for requesting email verification link
Route::post('/email/verification/resend', [UserController::class, 'resendVerificationMail'])->name('verification.send')->middleware('throttle:3,1');

//Route for clearing all session
Route::post('/logout/other-devices', [UserController::class, 'logoutAllDevices'])->middleware(['auth:sanctum', 'throttle:4,1']);

//Route for verifying otp
Route::post('/otp/verify', [UserController::class, 'verifyOtp'])->middleware('throttle:15,1');

//Route for changing password
Route::patch('/password', [UserController::class, 'changePassword'])->middleware(['auth:sanctum', 'throttle:4,1']);

//Route for requesting password reset otp
Route::post('/password/forgot', [UserController::class, 'requestPasswordResetOtp'])->middleware('throttle:4,1');

//Route for resetting password using otp
Route::post('/password/reset', [UserController::class, 'resetPasswordWithOtp'])->middleware('throttle:4,1');
