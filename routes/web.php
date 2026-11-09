<?php

use App\Http\Controllers\BookController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

// Task 1.4.3 - SP-01..04: trang sách cho khách, không yêu cầu đăng nhập
Route::get('sach', [BookController::class, 'index'])->name('books.index');
Route::get('sach/{slug}', [BookController::class, 'show'])->name('books.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
