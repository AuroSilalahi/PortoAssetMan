<?php

use App\Http\Controllers\AssetCategoryController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\TenantController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'loginForm'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login']);

});

Route::middleware('auth')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::resource('asset', AssetController::class);
    Route::resource('tenant', TenantController::class);
    Route::resource('rental', RentalController::class);

    Route::get('payment/{payment}/quote', [PaymentController::class, 'quote'])
        ->name('payment.quote');
    Route::post('payment/{payment}/transactions', [PaymentController::class, 'storeTransaction'])
        ->name('payment.transactions.store');
    Route::get('payment/{payment}/transactions/{transaction}/proof', [PaymentController::class, 'proof'])
        ->name('payment.transactions.proof');
    Route::resource('payment', PaymentController::class)
        ->only(['index', 'show']);

    Route::middleware('admin')->group(function () {
        Route::resource('asset-category', AssetCategoryController::class);
    });

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

});

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
});
