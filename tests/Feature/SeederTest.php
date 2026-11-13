<?php

use App\Models\Book;
use App\Models\StockMovement;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OrderSeeder;

test('order seeder is idempotent and maintains stock integrity', function () {
    // Lần chạy 1
    $this->seed(DatabaseSeeder::class);
    $initialCount = StockMovement::count();
    $cleanCodeStock = Book::find(1)->stock;

    // Lần chạy 2 (Chạy lại seeder)
    $this->seed(OrderSeeder::class);

    // 1. Số lượng bản ghi lịch sử kho không được tăng thêm
    expect(StockMovement::count())->toBe($initialCount);

    // 2. Tổng biến động kho phải luôn bằng tồn kho của sách
    $sumMovement = (int) StockMovement::where('book_id', 1)->sum('quantity_change');
    expect($sumMovement)->toBe($cleanCodeStock);
});
