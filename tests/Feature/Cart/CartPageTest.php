<?php

use App\Livewire\Cart\CartPage;
use App\Livewire\Cart\MiniCart;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\Category;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

test('khách vãng lai và khách đăng nhập truy cập trang giỏ hàng trống thành công', function () {
    $this->get(route('cart.index'))
        ->assertOk()
        ->assertSeeLivewire(CartPage::class)
        ->assertSee('Giỏ hàng của bạn đang trống')
        ->assertSee('Tiếp tục mua sắm')
        ->assertSee(route('books.index'));

    $user = User::factory()->create();
    $this->actingAs($user)
        ->get(route('cart.index'))
        ->assertOk()
        ->assertSeeLivewire(CartPage::class)
        ->assertSee('Giỏ hàng của bạn đang trống');
});

test('trang giỏ hàng hiển thị tách biệt hai loại bìa của cùng sách, đơn giá mới nhất và tạm tính VND', function () {
    $cartService = app(CartService::class);
    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Nhà Giả Kim',
        'slug' => 'nha-gia-kim',
        'author' => 'Paulo Coelho',
        'is_active' => true,
    ]);

    $paperback = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 89000,
        'stock' => 10,
    ]);

    $hardcover = BookCover::factory()->hardcover()->create([
        'book_id' => $book->id,
        'price' => 155000,
        'stock' => 5,
    ]);

    $cartService->addItem($paperback->id, 2);
    $cartService->addItem($hardcover->id, 1);

    // Đổi giá trong DB để chắc chắn CartPage luôn đọc giá mới nhất qua CartService
    $paperback->update(['price' => 95000]);

    $this->get(route('cart.index'))
        ->assertOk()
        ->assertSee('Nhà Giả Kim')
        ->assertSee('Paulo Coelho')
        ->assertSee('Bìa mềm')
        ->assertSee('Bìa cứng')
        ->assertSee('95.000 đ')
        ->assertSee('190.000 đ')
        ->assertSee('155.000 đ')
        ->assertSee('345.000 đ')
        ->assertSee('3 cuốn (2 sản phẩm)');
});

test('tăng, giảm, nhập trực tiếp số lượng và tự hạ khi vượt tồn kho BR-04', function () {
    $cartService = app(CartService::class);
    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Clean Code',
        'slug' => 'clean-code',
        'is_active' => true,
    ]);

    $cover = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 250000,
        'stock' => 4,
    ]);

    $cartService->addItem($cover->id, 2);

    $component = Livewire::test(CartPage::class)
        ->assertSet("quantities.{$cover->id}", 2)
        ->call('increment', $cover->id)
        ->assertSet('noticeType', 'success')
        ->assertSet("quantities.{$cover->id}", 3)
        ->assertSee('750.000 đ')
        ->assertDispatched('cart-updated', totalQuantity: 3);

    $component->call('decrement', $cover->id)
        ->assertSet('noticeType', 'success')
        ->assertSet("quantities.{$cover->id}", 2)
        ->assertSee('500.000 đ')
        ->assertDispatched('cart-updated', totalQuantity: 2);

    // Chặn giảm xuống dưới 1 và chặn nhập giá trị không hợp lệ
    $component->call('decrement', $cover->id)
        ->assertSet("quantities.{$cover->id}", 1)
        ->assertDispatched('cart-updated', totalQuantity: 1);

    $component->call('decrement', $cover->id)
        ->assertSet('noticeType', 'warning')
        ->assertSet("quantities.{$cover->id}", 1)
        ->assertSee('Số lượng sản phẩm tối thiểu là 1.')
        ->assertNotDispatched('cart-updated');

    $component->set("quantities.{$cover->id}", 'abc')
        ->assertSet('noticeType', 'warning')
        ->assertSet("quantities.{$cover->id}", 1)
        ->assertSee('Số lượng sản phẩm phải lớn hơn hoặc bằng 1.')
        ->assertNotDispatched('cart-updated');

    $component->set("quantities.{$cover->id}", 0)
        ->assertSet('noticeType', 'warning')
        ->assertSet("quantities.{$cover->id}", 1)
        ->assertSee('Số lượng sản phẩm phải lớn hơn hoặc bằng 1.')
        ->assertNotDispatched('cart-updated');

    $component->set("quantities.{$cover->id}", -3)
        ->assertSet('noticeType', 'warning')
        ->assertSet("quantities.{$cover->id}", 1)
        ->assertNotDispatched('cart-updated');

    // Nhập vượt tồn kho 4 -> tự kẹp về 4 theo BR-04 và đồng bộ Mini-cart
    $component->set("quantities.{$cover->id}", 99)
        ->assertSet('noticeType', 'warning')
        ->assertSet("quantities.{$cover->id}", 4)
        ->assertSee('Loại bìa này chỉ còn 4 cuốn. Số lượng đã được điều chỉnh.')
        ->assertSee('1.000.000 đ')
        ->assertDispatched('cart-updated', totalQuantity: 4);

    expect($cartService->getTotalQuantity())->toBe(4);
});

test('xóa từng dòng và xác nhận làm trống toàn bộ giỏ hàng cho khách đăng nhập', function () {
    $cartService = app(CartService::class);
    $user = User::factory()->create();
    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Đắc Nhân Tâm',
        'is_active' => true,
    ]);

    $paperback = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 80000,
        'stock' => 10,
    ]);

    $hardcover = BookCover::factory()->hardcover()->create([
        'book_id' => $book->id,
        'price' => 140000,
        'stock' => 10,
    ]);

    $this->actingAs($user);
    $cartService->addItem($paperback->id, 2, $user);
    $cartService->addItem($hardcover->id, 1, $user);

    $component = Livewire::test(CartPage::class)
        ->call('removeItem', $paperback->id)
        ->assertSet('noticeType', 'info')
        ->assertSee('Đã xóa sản phẩm khỏi giỏ hàng.')
        ->assertDispatched('cart-updated', totalQuantity: 1)
        ->assertDontSee('80.000 đ')
        ->assertSee('140.000 đ');

    expect($cartService->getTotalQuantity($user))->toBe(1);

    // Xác nhận xóa toàn bộ giỏ hàng
    $component->call('askClearCart')
        ->assertSet('confirmingClear', true)
        ->assertSee('Xác nhận xóa hết giỏ hàng?')
        ->call('cancelClearCart')
        ->assertSet('confirmingClear', false)
        ->call('askClearCart')
        ->call('clearCart')
        ->assertSet('confirmingClear', false)
        ->assertSee('Đã xóa toàn bộ sản phẩm trong giỏ hàng.')
        ->assertSee('Giỏ hàng của bạn đang trống')
        ->assertDispatched('cart-updated', totalQuantity: 0);

    expect($cartService->getTotalQuantity($user))->toBe(0);
});

test('cảnh báo và chặn thanh toán khi sách ẩn, danh mục ẩn, hết hàng hoặc vượt tồn kho BR-08 BR-09', function () {
    $cartService = app(CartService::class);
    $user = User::factory()->create();
    $visibleCategory = Category::factory()->create(['is_active' => true]);
    $categoryToHide = Category::factory()->create(['is_active' => true]);

    $bookExceeds = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $visibleCategory->id,
        'title' => 'Sách Vượt Tồn',
        'is_active' => true,
    ]);
    $coverExceeds = BookCover::factory()->paperback()->create([
        'book_id' => $bookExceeds->id,
        'price' => 100000,
        'stock' => 5,
    ]);

    $bookOut = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $visibleCategory->id,
        'title' => 'Sách Hết Hàng',
        'is_active' => true,
    ]);
    $coverOut = BookCover::factory()->paperback()->create([
        'book_id' => $bookOut->id,
        'price' => 120000,
        'stock' => 3,
    ]);

    $bookHidden = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $visibleCategory->id,
        'title' => 'Sách Bị Ẩn',
        'is_active' => true,
    ]);
    $coverHidden = BookCover::factory()->paperback()->create([
        'book_id' => $bookHidden->id,
        'price' => 90000,
        'stock' => 5,
    ]);

    $bookHiddenCategory = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $categoryToHide->id,
        'title' => 'Sách Danh Mục Ẩn',
        'is_active' => true,
    ]);
    $coverHiddenCategory = BookCover::factory()->paperback()->create([
        'book_id' => $bookHiddenCategory->id,
        'price' => 95000,
        'stock' => 5,
    ]);

    $this->actingAs($user);
    $cartService->addItem($coverExceeds->id, 4, $user);
    $cartService->addItem($coverOut->id, 1, $user);
    $cartService->addItem($coverHidden->id, 1, $user);
    $cartService->addItem($coverHiddenCategory->id, 1, $user);

    // Biến động dữ liệu phía admin
    $coverExceeds->update(['stock' => 2]);
    $coverOut->update(['stock' => 0]);
    $bookHidden->update(['is_active' => false]);
    $categoryToHide->update(['is_active' => false]);

    $component = Livewire::test(CartPage::class)
        ->assertSee('Giỏ hàng hiện có sản phẩm không còn kinh doanh, đã hết hàng hoặc vượt quá số lượng tồn kho.')
        ->assertSee('Loại bìa này chỉ còn 2 cuốn. Vui lòng giảm số lượng.')
        ->assertSee('Giảm về 2 cuốn')
        ->assertSee('Loại bìa này hiện đã hết hàng. Vui lòng xóa khỏi giỏ hàng.')
        ->assertSee('Sản phẩm hiện không còn kinh doanh. Vui lòng xóa khỏi giỏ hàng.');

    // Bấm thanh toán khi giỏ có lỗi phải bị chặn và báo lỗi
    $component->call('proceedToCheckout')
        ->assertSet('noticeType', 'error')
        ->assertSee('Vui lòng xử lý các sản phẩm không khả dụng hoặc vượt tồn kho trước khi thanh toán.')
        ->assertNoRedirect();

    // Sửa lần lượt: giảm nhanh sản phẩm vượt tồn, xóa sản phẩm hết hàng & ẩn
    $component->call('adjustToAvailableStock', $coverExceeds->id)
        ->assertSet("quantities.{$coverExceeds->id}", 2)
        ->assertDispatched('cart-updated', totalQuantity: 5);

    $component->call('removeItem', $coverOut->id)
        ->call('removeItem', $coverHidden->id)
        ->call('removeItem', $coverHiddenCategory->id);

    expect($cartService->getCart($user)['can_checkout'])->toBeTrue();

    $component->assertDontSee('Vui lòng xử lý các sản phẩm được cảnh báo để tiếp tục thanh toán.')
        ->call('proceedToCheckout');

    if (Route::has('checkout.index')) {
        $component->assertRedirect(route('checkout.index'));
    } else {
        $component->assertSet('noticeType', 'info')
            ->assertSee('Giỏ hàng đã hợp lệ.');
    }
});

test('trang giỏ hàng thoát mã HTML tránh XSS khi tên sách chứa thẻ script', function () {
    $cartService = app(CartService::class);
    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => '<script>alert("xss")</script>',
        'slug' => 'sach-xss',
        'is_active' => true,
    ]);
    $cover = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 70000,
        'stock' => 5,
    ]);

    $cartService->addItem($cover->id, 1);

    $this->get(route('cart.index'))
        ->assertOk()
        ->assertDontSee('<script>alert("xss")</script>', false)
        ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
});

test('tạm tính trên trang giỏ hàng và mini-cart không cộng tiền sách đã ngừng bán', function () {
    $cartService = app(CartService::class);
    $category = Category::factory()->create(['is_active' => true]);

    $activeBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Sách Đang Bán',
        'is_active' => true,
    ]);
    $activeCover = BookCover::factory()->paperback()->create([
        'book_id' => $activeBook->id,
        'price' => 150000,
        'stock' => 5,
    ]);

    $discontinuedBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Sách Ngừng Bán',
        'is_active' => true,
    ]);
    $discontinuedCover = BookCover::factory()->paperback()->create([
        'book_id' => $discontinuedBook->id,
        'price' => 90000,
        'stock' => 5,
    ]);

    $cartService->addItem($activeCover->id, 2);
    $cartService->addItem($discontinuedCover->id, 1);

    $discontinuedBook->update(['is_active' => false]);

    Livewire::test(CartPage::class)
        ->assertSee('300.000 đ')
        ->assertDontSee('390.000 đ')
        ->assertSee('Sản phẩm hiện không còn kinh doanh. Vui lòng xóa khỏi giỏ hàng.')
        ->call('proceedToCheckout')
        ->assertSet('noticeType', 'error')
        ->assertNoRedirect();

    Livewire::test(MiniCart::class)
        ->assertSee('300.000 đ')
        ->assertDontSee('390.000 đ');
});
