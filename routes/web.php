<?php

use App\Http\Controllers\AccountProfileController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});
Route::middleware(['auth'])->prefix('account')->name('account.')->group(function () {
    Route::get('profile', [AccountProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [AccountProfileController::class, 'update'])->name('profile.update');
    Route::put('password', [AccountProfileController::class, 'updatePassword'])->name('password.update');
    Route::post('avatar', [AccountProfileController::class, 'updateAvatar'])->name('avatar.update');
    Route::delete('avatar', [AccountProfileController::class, 'destroyAvatar'])->name('avatar.destroy');
});
require __DIR__.'/settings.php';
