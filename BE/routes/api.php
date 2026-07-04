<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ExpenseFundController;
use App\Http\Controllers\ExpenseGroupController;
use App\Http\Controllers\ExpenseGroupNotificationController;
use App\Http\Controllers\FundPlanController;
use App\Http\Controllers\PushSubscriptionController;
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
    Route::get('/expense-group-notifications', [ExpenseGroupNotificationController::class, 'index']);
    Route::post('/expense-group-notifications/read-all', [ExpenseGroupNotificationController::class, 'markAllRead']);
    Route::post('/expense-group-notifications/remind-fund', [ExpenseGroupNotificationController::class, 'remindFund'])
        ->middleware('throttle:3,1'); // chống spam: tối đa 3 lần/phút mỗi người
    Route::get('/funds', [ExpenseFundController::class, 'index']);
    Route::post('/funds', [ExpenseFundController::class, 'store']);
    Route::put('/funds/{fund}', [ExpenseFundController::class, 'update']);
    Route::delete('/funds/{fund}', [ExpenseFundController::class, 'destroy']);

    // Lịch trình / kế hoạch chi tiêu của từng quỹ
    Route::get('/funds/{fund}/plan-items', [FundPlanController::class, 'index']);
    Route::post('/funds/{fund}/plan-items', [FundPlanController::class, 'store']);
    Route::put('/funds/{fund}/plan-items/{item}', [FundPlanController::class, 'update']);
    Route::delete('/funds/{fund}/plan-items/{item}', [FundPlanController::class, 'destroy']);

    Route::get('/push/vapid-public-key', [PushSubscriptionController::class, 'vapidPublicKey']);
    Route::post('/push/subscriptions', [PushSubscriptionController::class, 'store']);
    Route::delete('/push/subscriptions', [PushSubscriptionController::class, 'destroy']);

    Route::apiResource('categories', CategoryController::class)->except(['show']);

    Route::get('/statistics', [TransactionController::class, 'statistics']);
    Route::get('/statistics/trend', [TransactionController::class, 'trend']);
    Route::apiResource('transactions', TransactionController::class)->except(['show']);
});
