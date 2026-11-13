<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\BookCatalogController;
use App\Http\Controllers\BookController;
use App\Livewire\Admin\Categories\Index as CategoryIndex;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

// Task 1.4.3 - SP-01..04: trang sách cho khách, không yêu cầu đăng nhập
Route::get('sach', [BookCatalogController::class, 'index'])
    ->name('books.index');

Route::get('sach/{slug}', [BookCatalogController::class, 'show'])
    ->name('books.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware(['auth', 'can:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::view('/', 'admin.dashboard')->name('dashboard');

        // Task 1.4.1 - SP-05 Category Management
        Route::livewire('categories', CategoryIndex::class)->name('categories.index');
        Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::patch('categories/{category}', [CategoryController::class, 'update']);
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
        Route::patch('categories/{category}/toggle', [CategoryController::class, 'toggleActive'])->name('categories.toggle');

        // Task 1.4.2 - SP-06 Book Management (Admin)
        Route::prefix('books')->name('books.')->group(function () {
            Route::get('/', [BookController::class, 'index'])->name('index');
            Route::post('/', [BookController::class, 'store'])->name('store');
            Route::get('{id}', [BookController::class, 'show'])->name('show');
            Route::post('{id}', [BookController::class, 'update'])->name('update');
            Route::patch('{id}/status', [BookController::class, 'toggleStatus'])->name('toggle');
            Route::delete('{id}', [BookController::class, 'destroy'])->name('destroy');
        });
    });

// Tương thích API endpoints cho các bài test và API client
Route::prefix('api/books')->group(function () {
    Route::get('/', [BookController::class, 'index']);
    Route::post('/', [BookController::class, 'store']);
    Route::get('{id}', [BookController::class, 'show']);
    Route::post('{id}', [BookController::class, 'update']);
    Route::patch('{id}/status', [BookController::class, 'toggleStatus']);
    Route::delete('{id}', [BookController::class, 'destroy']);
});

require __DIR__.'/settings.php';
