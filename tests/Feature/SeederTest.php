<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\OrderSeeder;

test('order seeder is idempotent and maintains stock integrity', function () {
    // Chuẩn bị dữ liệu mẫu với email chuẩn cho OrderSeeder
    $category = Category::factory()->create();

    User::factory()->create([
        'id' => 1,
        'email' => 'admin@bookstore.vn',
        'role' => 'admin',
    ]);
    User::factory()->create([
        'id' => 2,
        'email' => 'vana@gmail.com',
        'role' => 'customer',
    ]);

    Book::factory()->create(['id' => 1, 'category_id' => $category->id, 'stock' => 48]);
    Book::factory()->create(['id' => 2, 'category_id' => $category->id, 'stock' => 30]);
    Book::factory()->create(['id' => 3, 'category_id' => $category->id, 'stock' => 99]);
    Book::factory()->create(['id' => 4, 'category_id' => $category->id, 'stock' => 15]);

    // Lần chạy 1
    $this->seed(OrderSeeder::class);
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
