<?php

use App\Models\Book;
use App\Models\User;

// Danh sách Livewire dùng view phân trang riêng của Livewire ("Showing 1 to 20 of 37 results"),
// nên các khóa Showing / to / of / results phải có bản dịch tiếng Việt.

test('dòng tóm tắt phân trang ở trang quản trị hiện tiếng Việt', function (): void {
    Book::factory()->count(21)->create(['stock' => 2]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.inventory.index'))
        ->assertOk()
        ->assertSeeInOrder(['Hiển thị', '1', 'đến', '20', 'trong tổng số', '21', 'kết quả'])
        ->assertDontSee('Showing');
});

test('dòng tóm tắt phân trang vẫn là tiếng Anh khi chọn tiếng Anh', function (): void {
    Book::factory()->count(21)->create(['stock' => 2]);

    $this->actingAs(User::factory()->admin()->create())
        ->withSession(['locale' => 'en'])
        ->get(route('admin.inventory.index'))
        ->assertOk()
        ->assertSeeInOrder(['Showing', '1', 'to', '20', 'of', '21', 'results'])
        ->assertDontSee('Hiển thị');
});
