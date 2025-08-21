<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Route::get('/', function () {
//     return Inertia::render('Frontend/HomeView', [
//         'canLogin' => Route::has('login'),
//         'canRegister' => Route::has('register'),
//         'laravelVersion' => Application::VERSION,
//         'phpVersion' => PHP_VERSION,
//     ]);
// })->name('/');

// Route::get('/dashboard', function () {
//     return Inertia::render('Dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/to-dashboard', function () {
    return redirect('/dashboard');
})->name('to.dashboard');

// Payment callback routes (for redirect flow)
Route::get('/payment/finish', [App\Http\Controllers\PaymentController::class, 'paymentFinish'])->name('payment.finish');
Route::get('/payment/unfinish', [App\Http\Controllers\PaymentController::class, 'paymentUnfinish'])->name('payment.unfinish');
Route::get('/payment/error', [App\Http\Controllers\PaymentController::class, 'paymentError'])->name('payment.error');

require __DIR__ . '/auth.php';
require __DIR__ . '/api.php';
require __DIR__ . '/frontend.php';
