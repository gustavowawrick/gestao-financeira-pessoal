<?php

// O OpenAI Codex auxiliou na implementação da API, da modelagem financeira e dos testes.

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\SummaryController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Middleware\RequireSpaSession;
use Illuminate\Support\Facades\Route;

Route::middleware([RequireSpaSession::class, 'throttle:10,1'])->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::get('/categories/{category}', [CategoryController::class, 'show'])->can('view', 'category');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->can('update', 'category');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->can('delete', 'category');

    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::post('/transactions', [TransactionController::class, 'store']);
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->can('view', 'transaction');
    Route::put('/transactions/{transaction}', [TransactionController::class, 'update'])->can('update', 'transaction');
    Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->can('delete', 'transaction');

    Route::get('/summary', SummaryController::class);

    Route::post('/logout', [AuthController::class, 'logout'])->middleware(RequireSpaSession::class);
});
