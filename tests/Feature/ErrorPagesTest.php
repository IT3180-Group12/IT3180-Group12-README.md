<?php

use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;

it('renders friendly 404 page in Vietnamese', function () {
    $this->get('/duong-dan-khong-ton-tai')
        ->assertStatus(404)
        ->assertSee('404')
        ->assertSee('Rất tiếc, không tìm thấy trang này!');
});

it('renders friendly 403 page', function () {
    Route::middleware('web')->get('/_test-403', fn () => abort(403));

    $this->get('/_test-403')
        ->assertStatus(403)
        ->assertSee('403')
        ->assertSee('Rất tiếc, bạn không có quyền truy cập!');
});

it('renders friendly 419 page on token mismatch', function () {
    Route::middleware('web')->get('/_test-419', fn () => throw new TokenMismatchException);

    $this->get('/_test-419')
        ->assertStatus(419)
        ->assertSee('419')
        ->assertSee('Tải lại trang');
});

it('renders friendly 500 page when debug is disabled', function () {
    config(['app.debug' => false]);
    Route::middleware('web')->get('/_test-500', fn () => abort(500));

    $this->get('/_test-500')
        ->assertStatus(500)
        ->assertSee('500')
        ->assertSee('Rất tiếc, đã xảy ra lỗi hệ thống!');
});
