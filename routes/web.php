<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\LandingController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::livewire('products/{product}', 'pages::product-show')->name('products.show');
    Route::get('/categories', [CategoryController::class, 'index'])
        ->name('categories.index');
});

require __DIR__.'/settings.php';
