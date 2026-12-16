<?php

use App\Models\BookCover;
use App\Models\Setting;

test('ngưỡng sắp hết hàng mặc định sau khi migrate là 5', function (): void {
    expect(BookCover::lowStockThreshold())->toBe(5);
});

test('ngưỡng sắp hết hàng lấy theo giá trị Admin cấu hình trong settings', function (): void {
    Setting::set('low_stock_threshold', 8);

    expect(BookCover::lowStockThreshold())->toBe(8);
});

test('chưa có cấu hình trong settings thì dùng ngưỡng trong config', function (): void {
    config(['bookstore.low_stock_threshold' => 7]);
    Setting::query()->where('key', 'low_stock_threshold')->delete();

    expect(BookCover::lowStockThreshold())->toBe(7);
});

test('giá trị cấu hình không hợp lệ thì bỏ qua và dùng ngưỡng trong config', function (string $invalid): void {
    config(['bookstore.low_stock_threshold' => 6]);
    Setting::set('low_stock_threshold', $invalid);

    expect(BookCover::lowStockThreshold())->toBe(6);
})->with([
    'chữ' => ['abc'],
    'số 0' => ['0'],
    'số âm' => ['-3'],
    'số thập phân' => ['7.5'],
    'chuỗi rỗng' => [''],
]);
