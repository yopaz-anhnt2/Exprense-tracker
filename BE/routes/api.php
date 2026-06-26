<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ExpenseGroupController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

// Public
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/expense-groups', [ExpenseGroupController::class, 'index']);
    Route::post('/expense-groups', [ExpenseGroupController::class, 'store']);
    Route::post('/expense-groups/join', [ExpenseGroupController::class, 'join']);
    Route::post('/expense-groups/{expenseGroup}/switch', [ExpenseGroupController::class, 'switch']);

    Route::apiResource('categories', CategoryController::class)->except(['show']);

    Route::get('/statistics', [TransactionController::class, 'statistics']);
    Route::apiResource('transactions', TransactionController::class)->except(['show']);
});
