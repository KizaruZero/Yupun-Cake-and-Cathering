<?php
use App\Http\Controllers\ProductController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;


Route::get('/api/products', [ProductController::class, 'getProducts']);
Route::get('/api/products/popular', [ProductController::class, 'getPopularProducts']);
Route::get('/api/category/{id}', [ProductController::class, 'getCategoryProducts']);
Route::get('/api/product/{id}', [ProductController::class, 'getProductDetail']);
Route::get('/api/cart', [ProductController::class, 'viewCart']);

// Payment configuration (public endpoint)
Route::get('/api/payments/config', [PaymentController::class, 'getConfig']);

// Midtrans webhook (public endpoint with signature verification)
Route::post('/api/webhooks/midtrans', [PaymentController::class, 'handleWebhook'])
    ->middleware(['verify.midtrans.signature']);

// add auth middleware
Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/api/cart/add/{id}', [ProductController::class, 'addToCart'])->name('cart.add');
    Route::post('/api/cart/update/{id}', [ProductController::class, 'updateCart'])->name('cart.update');
    Route::post('/api/cart/remove/{id}', [ProductController::class, 'removeFromCart'])->name('cart.remove');

    Route::post('/api/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/api/order/history', [OrderController::class, 'getOrderHistory'])->name('orders.history');


    // Legacy order endpoint (for backward compatibility)
    Route::post('/api/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/api/order/history', [OrderController::class, 'getOrderHistory'])->name('orders.history');

    // New payment endpoints
    Route::post('/api/payments', [PaymentController::class, 'createPayment'])->name('payments.create');
    Route::get('/api/payments/{orderId}/status', [PaymentController::class, 'getPaymentStatus'])->name('payments.status');
    Route::post('/api/payments/{orderId}/cancel', [PaymentController::class, 'cancelPayment'])->name('payments.cancel');
});


