<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Health check
    Route::get('/ping', fn () => response()->json(['status' => 'ok', 'version' => 'v1']));

    // Public Auth & Catalog routes
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::get('/catalog/meta', [ProductController::class, 'catalogMeta']);
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{slug}', [ProductController::class, 'show']);

    // Public Payment Webhooks & Local Sandbox Simulator
    Route::post('/webhooks/{provider}', [PaymentController::class, 'webhook']);
    Route::post('/sandbox/payments/{transactionId}/simulate', [PaymentController::class, 'simulateSandbox']);

    // Protected Customer / Seller routes
    Route::middleware('auth:sanctum')->group(function () {
        // Auth Profile
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Shopping Cart
        Route::get('/cart', [CartController::class, 'index']);
        Route::post('/cart/items', [CartController::class, 'addItem']);
        Route::patch('/cart/items/{id}', [CartController::class, 'updateItem']);
        Route::delete('/cart/items/{id}', [CartController::class, 'removeItem']);

        // Orders
        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/{id}', [OrderController::class, 'show']);
        Route::post('/orders', [OrderController::class, 'store']);

        // Payments
        Route::post('/payments/checkout', [PaymentController::class, 'checkout']);
        Route::get('/payments/{transactionId}/status', [PaymentController::class, 'status']);
    });
});