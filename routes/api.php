<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ExpenseController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SummaryController;

Route::prefix('v1')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::apiResource('categories', CategoryController::class)->except('show');
        Route::apiResource('expenses', ExpenseController::class);
        Route::get('summary', SummaryController::class);
        Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    });
});