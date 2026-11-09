<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware(['auth', 'can:admin'])
    ->prefix('admin')   // add 'admin' to all routes below, e.g. / = /admin/
    ->name('admin.')    // add 'admin.' to all route names below, e.g. dashboard = admin.dashboard
    ->group(function () {
        Route::view('/', 'admin.dashboard')->name('dashboard');  // admin.dashboard = resources/views/admin/dashboard.blade.php
        // add more admin routes here, e.g. Route::view('users', 'admin.users')->name('users');
    });

require __DIR__.'/settings.php';
