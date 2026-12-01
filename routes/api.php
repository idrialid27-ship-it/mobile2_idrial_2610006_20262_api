<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

// API tanpa login
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// API wajib login
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/profile', [AuthController::class, 'profile']);

    Route::put('/profile', [AuthController::class, 'updateProfile']);

    Route::post('/change-password', [AuthController::class, 'changePassword']);

    Route::post('/upload-foto', [AuthController::class, 'uploadFoto']);

    Route::post('/logout', [AuthController::class, 'logout']);

});
