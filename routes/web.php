<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\BookCatalogController;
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
    });

require __DIR__.'/settings.php';
