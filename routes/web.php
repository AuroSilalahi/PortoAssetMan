<?php

use App\Http\Controllers\TenantController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetCategoryController;

// Route::get('/', function () {
//     return view('welcome');
// });

Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'loginForm'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login']);

});

Route::middleware('auth')->group(function () {

    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::resource('asset', AssetController::class);
    Route::resource('tenant', TenantController::class);

    Route::middleware('admin')->group(function () {
        Route::resource('asset-category', AssetCategoryController::class);
    });


    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

});

Route::redirect('/', '/login');