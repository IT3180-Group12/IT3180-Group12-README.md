<?php

use Illuminate\Support\Facades\DB;
use Tests\Support\TestDatabaseGuard;

// Kết nối "guard_probe" chỉ dùng để thử chốt an toàn. Không chạy câu SQL nào,
// nên Laravel không thật sự kết nối tới MySQL.

afterEach(function () {
    DB::purge('guard_probe');
});

test('database đang dùng cho test nằm trong danh sách cho phép', function () {
    expect(DB::connection()->getDatabaseName())->toBeIn(TestDatabaseGuard::ALLOWED);
});

test('cho phép khi database là bookstore_test', function () {
    config(['database.connections.guard_probe' => [
        'driver' => 'mysql',
        'database' => 'bookstore_test',
    ]]);

    expect(fn () => TestDatabaseGuard::ensureSafe($this->app, 'guard_probe'))
        ->not->toThrow(RuntimeException::class);
});

test('từ chối khi database là bookstore', function () {
    config(['database.connections.guard_probe' => [
        'driver' => 'mysql',
        'database' => 'bookstore',
    ]]);

    expect(fn () => TestDatabaseGuard::ensureSafe($this->app, 'guard_probe'))
        ->toThrow(RuntimeException::class, '[bookstore]');
});

test('từ chối khi trường database là bookstore_test nhưng DB_URL trỏ tới bookstore', function () {
    config(['database.connections.guard_probe' => [
        'driver' => 'mysql',
        'url' => 'mysql://bookstore:secret@127.0.0.1:3306/bookstore',
        'database' => 'bookstore_test',
    ]]);

    expect(fn () => TestDatabaseGuard::ensureSafe($this->app, 'guard_probe'))
        ->toThrow(RuntimeException::class, '[bookstore]');
});
