<?php

use App\Http\Controllers\BookController;

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::prefix('api/books')->group(function () {
    Route::get('/', [BookController::class, 'index']);
    Route::post('/', [BookController::class, 'store']);
    Route::get('/{id}', [BookController::class, 'show']);
    Route::post('/{id}', [BookController::class, 'update']);
    Route::patch('/{id}/status', [BookController::class, 'toggleStatus']);
    Route::delete('/{id}', [BookController::class, 'destroy']);
});

require __DIR__.'/settings.php';
