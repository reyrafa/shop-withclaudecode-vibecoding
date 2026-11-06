<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::get('/products', [ProductController::class, 'index'])
        ->name('products.index');
    Route::get('/categories', [CategoryController::class, 'index'])
        ->name('categories.index');
});

require __DIR__.'/settings.php';
