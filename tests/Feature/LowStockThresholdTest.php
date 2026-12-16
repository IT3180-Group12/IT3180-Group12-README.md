<?php

use App\Livewire\Admin\Books\Index as AdminBooksIndex;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\Setting;
use App\Models\User;
use Livewire\Livewire;

test('ngưỡng sắp hết hàng mặc định sau khi migrate là 5', function (): void {
    expect(BookCover::lowStockThreshold())->toBe(5);
});

test('ngưỡng sắp hết hàng lấy theo giá trị Admin cấu hình trong settings', function (): void {
    Setting::set('low_stock_threshold', 8);

    expect(BookCover::lowStockThreshold())->toBe(8);
});

test('chưa có cấu hình trong settings thì dùng ngưỡng trong config', function (): void {
    config(['bookstore.low_stock_threshold' => 7]);
    Setting::query()->where('key', 'low_stock_threshold')->firstOrFail()->delete();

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

test('isLowStock và scope lowStock dùng ngưỡng Admin cấu hình', function (): void {
    Setting::set('low_stock_threshold', 10);

    $book = Book::factory()->create(['stock' => 8]);
    $cover = $book->covers()->firstOrFail();
    $healthy = Book::factory()->create(['stock' => 11])->covers()->firstOrFail();

    expect($cover->isLowStock())->toBeTrue()
        ->and($cover->stockStatus())->toBe('low_stock')
        ->and($healthy->isLowStock())->toBeFalse()
        ->and(BookCover::query()->lowStock()->pluck('id')->all())->toBe([$cover->id]);

    Setting::set('low_stock_threshold', 5);

    expect($cover->isLowStock())->toBeFalse()
        ->and($cover->stockStatus())->toBe('in_stock')
        ->and(BookCover::query()->lowStock()->count())->toBe(0);
});

test('trang chi tiết sách cảnh báo sắp hết theo ngưỡng Admin cấu hình', function (): void {
    $book = Book::factory()->create(['slug' => 'nguong-tuy-chinh', 'stock' => 8]);

    $this->get(route('books.show', $book->slug))->assertDontSee('Chỉ còn 8 cuốn');

    Setting::set('low_stock_threshold', 10);

    $this->get(route('books.show', $book->slug))->assertSee('Chỉ còn 8 cuốn');
});

test('trang Tổng quan admin liệt kê loại bìa sắp hết theo ngưỡng Admin cấu hình', function (): void {
    $admin = User::factory()->admin()->create();
    Book::factory()->create(['title' => 'Sách còn tám cuốn', 'stock' => 8]);

    Livewire::actingAs($admin)
        ->test(AdminDashboard::class)
        ->assertDontSee('Sách còn tám cuốn')
        ->assertSee(__('All books are well stocked.'));

    Setting::set('low_stock_threshold', 10);

    Livewire::actingAs($admin)
        ->test(AdminDashboard::class)
        ->assertSee('Sách còn tám cuốn')
        ->assertSee('Chỉ còn 8 cuốn');
});

test('danh sách sách của admin gắn nhãn và lọc Sắp hết theo ngưỡng Admin cấu hình', function (): void {
    $admin = User::factory()->admin()->create();
    Book::factory()->create(['title' => 'Sách còn tám cuốn', 'stock' => 8]);

    Livewire::actingAs($admin)
        ->test(AdminBooksIndex::class)
        ->assertViewHas('lowStockThreshold', 5)
        ->assertViewHas('lowStockBooksCount', 0)
        ->assertSee(__('In stock (:count)', ['count' => 8]));

    Setting::set('low_stock_threshold', 10);

    Livewire::actingAs($admin)
        ->test(AdminBooksIndex::class)
        ->assertViewHas('lowStockThreshold', 10)
        ->assertViewHas('lowStockBooksCount', 1)
        ->assertSee(__('Low stock (:count)', ['count' => 8]))
        ->call('setStockFilter', 'low_stock')
        ->assertSee('Sách còn tám cuốn');
});

test('trang giỏ hàng cảnh báo sắp hết theo ngưỡng Admin cấu hình', function (): void {
    ['user' => $user] = customerWithCart([[100000, 8, 1]]);

    $this->actingAs($user)->get(route('cart.index'))
        ->assertOk()
        ->assertSee('Còn 8 cuốn')
        ->assertDontSee('Chỉ còn 8 cuốn');

    Setting::set('low_stock_threshold', 10);

    $this->actingAs($user)->get(route('cart.index'))
        ->assertOk()
        ->assertSee('Chỉ còn 8 cuốn');
});

test('khối Sắp hết hàng ở trang Tổng quan có link Xem tất cả sang trang Tồn kho', function (): void {
    Livewire::actingAs(User::factory()->admin()->create())
        ->test(AdminDashboard::class)
        ->assertSeeHtml('href="'.route('admin.inventory.index').'"')
        ->assertSee(__('View all'));
});
