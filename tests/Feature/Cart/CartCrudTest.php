<?php

use App\Livewire\Books\PurchaseBox;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Support\Facades\Session;
use Livewire\Livewire;

test('khách vãng lai thêm nhiều biến thể của cùng sách, cộng dồn và giới hạn theo tồn kho BR-04', function () {
    $cartService = app(CartService::class);
    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Đắc Nhân Tâm',
        'slug' => 'dac-nhan-tam',
        'author' => 'Dale Carnegie',
        'is_active' => true,
    ]);

    $paperback = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 88000,
        'stock' => 5,
    ]);

    $hardcover = BookCover::factory()->hardcover()->create([
        'book_id' => $book->id,
        'price' => 145000,
        'stock' => 3,
    ]);

    $firstAdd = $cartService->addItem($paperback->id, 2);
    expect($firstAdd['status'])->toBe(CartService::STATUS_ADDED)
        ->and($firstAdd['quantity'])->toBe(2)
        ->and($firstAdd['total_quantity'])->toBe(2);

    $secondVariantAdd = $cartService->addItem($hardcover->id, 1);
    expect($secondVariantAdd['status'])->toBe(CartService::STATUS_ADDED)
        ->and($secondVariantAdd['quantity'])->toBe(1)
        ->and($secondVariantAdd['total_quantity'])->toBe(3);

    // Thêm trùng bìa mềm vượt quá tồn kho 5 phải tự hạ về mức tối đa
    $adjustedAdd = $cartService->addItem($paperback->id, 10);
    expect($adjustedAdd['status'])->toBe(CartService::STATUS_ADJUSTED)
        ->and($adjustedAdd['quantity'])->toBe(5)
        ->and($adjustedAdd['total_quantity'])->toBe(6);

    // Đã có tối đa tồn kho trong giỏ thì lần thêm tiếp bị từ chối
    $rejectedAdd = $cartService->addItem($paperback->id, 1);
    expect($rejectedAdd['status'])->toBe(CartService::STATUS_REJECTED)
        ->and($rejectedAdd['quantity'])->toBe(5)
        ->and($rejectedAdd['total_quantity'])->toBe(6);

    $cart = $cartService->getCart();
    expect($cart['item_count'])->toBe(2)
        ->and($cart['total_quantity'])->toBe(6)
        ->and($cart['subtotal'])->toBe((5 * 88000) + (1 * 145000))
        ->and($cart['has_issues'])->toBeFalse()
        ->and($cart['can_checkout'])->toBeTrue()
        ->and($cartService->getTotalQuantity())->toBe(6)
        ->and(Session::get(CartService::SESSION_KEY))->toBe([
            $paperback->id => 5,
            $hardcover->id => 1,
        ]);
});

test('khách vãng lai bị chặn thêm biến thể không hợp lệ và thực hiện sửa xóa làm trống giỏ hàng', function () {
    $cartService = app(CartService::class);
    $activeCategory = Category::factory()->create(['is_active' => true]);
    $hiddenCategory = Category::factory()->inactive()->create();

    $activeBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $activeCategory->id,
        'is_active' => true,
    ]);
    $cover = BookCover::factory()->paperback()->create([
        'book_id' => $activeBook->id,
        'price' => 100000,
        'stock' => 4,
    ]);
    $outOfStockCover = BookCover::factory()->hardcover()->outOfStock()->create([
        'book_id' => $activeBook->id,
        'price' => 160000,
    ]);

    $hiddenBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $activeCategory->id,
        'is_active' => false,
    ]);
    $hiddenBookCover = BookCover::factory()->paperback()->create([
        'book_id' => $hiddenBook->id,
        'price' => 90000,
        'stock' => 10,
    ]);

    $bookInHiddenCategory = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $hiddenCategory->id,
        'is_active' => true,
    ]);
    $hiddenCategoryCover = BookCover::factory()->paperback()->create([
        'book_id' => $bookInHiddenCategory->id,
        'price' => 95000,
        'stock' => 10,
    ]);

    expect($cartService->addItem($cover->id, 0)['status'])->toBe(CartService::STATUS_REJECTED)
        ->and($cartService->addItem($cover->id, -2)['status'])->toBe(CartService::STATUS_REJECTED)
        ->and($cartService->addItem(999999, 1)['status'])->toBe(CartService::STATUS_REJECTED)
        ->and($cartService->addItem($outOfStockCover->id, 1)['status'])->toBe(CartService::STATUS_REJECTED)
        ->and($cartService->addItem($hiddenBookCover->id, 1)['status'])->toBe(CartService::STATUS_REJECTED)
        ->and($cartService->addItem($hiddenCategoryCover->id, 1)['status'])->toBe(CartService::STATUS_REJECTED)
        ->and($cartService->getTotalQuantity())->toBe(0);

    $cartService->addItem($cover->id, 2);

    // Cập nhật số lượng nhỏ hơn 1 bị từ chối và giữ nguyên giỏ
    $invalidUpdate = $cartService->updateQuantity($cover->id, 0);
    expect($invalidUpdate['status'])->toBe(CartService::STATUS_REJECTED)
        ->and($invalidUpdate['quantity'])->toBe(2)
        ->and($cartService->getTotalQuantity())->toBe(2);

    // Cập nhật vượt tồn tự hạ về tồn tối đa
    $adjustedUpdate = $cartService->updateQuantity($cover->id, 9);
    expect($adjustedUpdate['status'])->toBe(CartService::STATUS_ADJUSTED)
        ->and($adjustedUpdate['quantity'])->toBe(4)
        ->and($cartService->getTotalQuantity())->toBe(4);

    // Cập nhật hợp lệ
    $validUpdate = $cartService->updateQuantity($cover->id, 3);
    expect($validUpdate['status'])->toBe(CartService::STATUS_UPDATED)
        ->and($validUpdate['quantity'])->toBe(3)
        ->and($cartService->getTotalQuantity())->toBe(3);

    // Cập nhật biến thể chưa có trong giỏ bị từ chối
    expect($cartService->updateQuantity($outOfStockCover->id, 1)['status'])->toBe(CartService::STATUS_REJECTED);

    // Xóa biến thể không tồn tại trong giỏ trả false, xóa đúng biến thể trả true và dọn session
    expect($cartService->removeItem(999999))->toBeFalse()
        ->and($cartService->removeItem($cover->id))->toBeTrue()
        ->and($cartService->getTotalQuantity())->toBe(0)
        ->and(Session::has(CartService::SESSION_KEY))->toBeFalse();

    // Làm trống toàn bộ giỏ hàng
    $cartService->addItem($cover->id, 2);
    $cartService->clear();
    expect($cartService->getTotalQuantity())->toBe(0)
        ->and($cartService->getCart()['items'])->toBe([])
        ->and(Session::has(CartService::SESSION_KEY))->toBeFalse();
});

test('khách đăng nhập thực hiện đầy đủ CRUD giỏ hàng lưu DB và cách ly giữa hai tài khoản', function () {
    $cartService = app(CartService::class);
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $paperback = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 110000,
        'stock' => 6,
    ]);
    $hardcover = BookCover::factory()->hardcover()->create([
        'book_id' => $book->id,
        'price' => 180000,
        'stock' => 2,
    ]);

    $this->actingAs($userA);

    expect($cartService->addItem($paperback->id, 2)['status'])->toBe(CartService::STATUS_ADDED)
        ->and($cartService->addItem($hardcover->id, 5)['status'])->toBe(CartService::STATUS_ADJUSTED)
        ->and($cartService->addItem($hardcover->id, 1)['status'])->toBe(CartService::STATUS_REJECTED);

    $cartA = Cart::query()->where('user_id', $userA->id)->firstOrFail();
    $this->assertDatabaseHas('cart_items', [
        'cart_id' => $cartA->id,
        'book_id' => $book->id,
        'book_cover_id' => $paperback->id,
        'quantity' => 2,
    ]);
    $this->assertDatabaseHas('cart_items', [
        'cart_id' => $cartA->id,
        'book_id' => $book->id,
        'book_cover_id' => $hardcover->id,
        'quantity' => 2,
    ]);

    expect($cartService->getTotalQuantity())->toBe(4)
        ->and($cartService->getCart()['total_quantity'])->toBe(4)
        ->and($cartService->getCart()['subtotal'])->toBe((2 * 110000) + (2 * 180000));

    // User B thao tác trên giỏ riêng không làm thay đổi giỏ của User A
    $this->actingAs($userB);
    expect($cartService->getTotalQuantity())->toBe(0);
    $cartService->addItem($paperback->id, 1);
    expect($cartService->getTotalQuantity())->toBe(1);
    $cartService->clear();
    expect($cartService->getTotalQuantity())->toBe(0);

    // Quay lại User A: cập nhật, xóa từng dòng và làm trống giỏ DB
    $this->actingAs($userA);
    expect($cartService->getTotalQuantity())->toBe(4);

    $rejectedInvalidQty = $cartService->updateQuantity($paperback->id, 0);
    expect($rejectedInvalidQty['status'])->toBe(CartService::STATUS_REJECTED)
        ->and($rejectedInvalidQty['quantity'])->toBe(2);

    $updatedQty = $cartService->updateQuantity($paperback->id, 5);
    expect($updatedQty['status'])->toBe(CartService::STATUS_UPDATED)
        ->and($updatedQty['quantity'])->toBe(5)
        ->and($cartService->getTotalQuantity())->toBe(7);

    $adjustedUpdate = $cartService->updateQuantity($paperback->id, 9);
    expect($adjustedUpdate['status'])->toBe(CartService::STATUS_ADJUSTED)
        ->and($adjustedUpdate['quantity'])->toBe(6);

    expect($cartService->removeItem($hardcover->id))->toBeTrue()
        ->and($cartService->removeItem($hardcover->id))->toBeFalse()
        ->and(CartItem::query()->where('cart_id', $cartA->id)->count())->toBe(1);

    $cartService->clear();
    expect(CartItem::query()->where('cart_id', $cartA->id)->count())->toBe(0)
        ->and($cartService->getTotalQuantity())->toBe(0);
});

test('getCart đọc giá mới nhất và cảnh báo khi sách ẩn, danh mục ẩn, hết hàng hoặc vượt tồn kho', function () {
    $cartService = app(CartService::class);
    $user = User::factory()->create();
    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $cover = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 100000,
        'stock' => 5,
    ]);

    $this->actingAs($user);
    $cartService->addItem($cover->id, 4);

    // Admin tăng giá -> giỏ phản ánh đơn giá và tổng tiền mới
    $cover->update(['price' => 125000]);
    $afterPriceChange = $cartService->getCart();
    expect($afterPriceChange['items'][0]['unit_price'])->toBe(125000)
        ->and($afterPriceChange['items'][0]['line_total'])->toBe(500000)
        ->and($afterPriceChange['subtotal'])->toBe(500000)
        ->and($afterPriceChange['can_checkout'])->toBeTrue();

    // Tồn kho giảm thấp hơn số lượng trong giỏ -> gắn cảnh báo exceeds_stock và chặn checkout
    $cover->update(['stock' => 2]);
    $exceedsCart = $cartService->getCart();
    expect($exceedsCart['has_issues'])->toBeTrue()
        ->and($exceedsCart['can_checkout'])->toBeFalse()
        ->and($exceedsCart['subtotal'])->toBe(0)
        ->and($exceedsCart['items'][0]['is_available'])->toBeFalse()
        ->and($exceedsCart['items'][0]['issue_code'])->toBe(CartService::ISSUE_EXCEEDS_STOCK);

    // Tồn kho về 0 -> gắn out_of_stock và chặn cả cập nhật số lượng
    $cover->update(['stock' => 0]);
    $outOfStockCart = $cartService->getCart();
    expect($outOfStockCart['can_checkout'])->toBeFalse()
        ->and($outOfStockCart['subtotal'])->toBe(0)
        ->and($outOfStockCart['items'][0]['issue_code'])->toBe(CartService::ISSUE_OUT_OF_STOCK)
        ->and($cartService->updateQuantity($cover->id, 1)['status'])->toBe(CartService::STATUS_REJECTED);

    // Sách hoặc danh mục bị ẩn -> gắn book_hidden
    $cover->update(['stock' => 10]);
    $book->update(['is_active' => false]);
    $hiddenBookCart = $cartService->getCart();
    expect($hiddenBookCart['can_checkout'])->toBeFalse()
        ->and($hiddenBookCart['subtotal'])->toBe(0)
        ->and($hiddenBookCart['items'][0]['issue_code'])->toBe(CartService::ISSUE_BOOK_HIDDEN)
        ->and($cartService->updateQuantity($cover->id, 2)['status'])->toBe(CartService::STATUS_REJECTED);

    $book->update(['is_active' => true]);
    $category->update(['is_active' => false]);
    $hiddenCategoryCart = $cartService->getCart();
    expect($hiddenCategoryCart['can_checkout'])->toBeFalse()
        ->and($hiddenCategoryCart['subtotal'])->toBe(0)
        ->and($hiddenCategoryCart['items'][0]['issue_code'])->toBe(CartService::ISSUE_BOOK_HIDDEN);
});

test('biến thể bị xóa khỏi CSDL được tự động dọn khỏi session khi đọc giỏ hàng và đếm số lượng', function () {
    $cartService = app(CartService::class);
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $keepCover = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 90000,
        'stock' => 5,
    ]);
    $deletedCover = BookCover::factory()->hardcover()->create([
        'book_id' => $book->id,
        'price' => 150000,
        'stock' => 4,
    ]);

    $cartService->addItem($keepCover->id, 2);
    $cartService->addItem($deletedCover->id, 1);
    $deletedCoverId = $deletedCover->id;
    $deletedCover->delete();

    expect($cartService->getTotalQuantity())->toBe(2)
        ->and(Session::get(CartService::SESSION_KEY))->toBe([$keepCover->id => 2]);

    Session::put(CartService::SESSION_KEY, [
        $keepCover->id => 2,
        $deletedCoverId => 3,
    ]);

    $cart = $cartService->getCart();
    expect($cart['item_count'])->toBe(1)
        ->and($cart['total_quantity'])->toBe(2)
        ->and(Session::get(CartService::SESSION_KEY))->toBe([$keepCover->id => 2]);
});

test('PurchaseBox lưu giỏ hàng thật vào Session và DB đồng thời phát sự kiện cart-updated', function () {
    $cartService = app(CartService::class);
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $cover = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 120000,
        'stock' => 4,
    ]);

    // 1. Khách vãng lai thêm vào giỏ qua PurchaseBox
    $guestComponent = Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')])
        ->set('quantity', 2)
        ->call('addToCart')
        ->assertSet('noticeType', 'success')
        ->assertSee('Đã thêm sách vào giỏ hàng.')
        ->assertDispatched('book-variant-selected', bookId: $book->id, bookCoverId: $cover->id, quantity: 2)
        ->assertDispatched('cart-updated', totalQuantity: 2);

    expect($cartService->getTotalQuantity())->toBe(2);

    // Thêm lần 2 khiến tổng (2 + 3) vượt tồn kho 4 -> tự kẹp về 4 và báo warning
    $guestComponent->set('quantity', 3)
        ->call('addToCart')
        ->assertSet('noticeType', 'warning')
        ->assertSee('Loại bìa này chỉ còn 4 cuốn. Giỏ hàng đã được cập nhật về mức tối đa.')
        ->assertDispatched('cart-updated', totalQuantity: 4);

    expect($cartService->getTotalQuantity())->toBe(4);

    // Đã có tối đa 4 cuốn trong giỏ, bấm thêm tiếp bị từ chối và không phát cart-updated
    $guestComponent->set('quantity', 1)
        ->call('addToCart')
        ->assertSet('noticeType', 'warning')
        ->assertSee('Bạn đã có tối đa 4 cuốn loại bìa này trong giỏ hàng.')
        ->assertNotDispatched('book-variant-selected')
        ->assertNotDispatched('cart-updated');

    // 2. Khách đăng nhập thêm vào giỏ qua PurchaseBox phải ghi vào DB
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')])
        ->set('quantity', 3)
        ->call('addToCart')
        ->assertSet('noticeType', 'success')
        ->assertDispatched('cart-updated', totalQuantity: 3);

    $cart = Cart::query()->where('user_id', $user->id)->firstOrFail();
    $this->assertDatabaseHas('cart_items', [
        'cart_id' => $cart->id,
        'book_id' => $book->id,
        'book_cover_id' => $cover->id,
        'quantity' => 3,
    ]);
});

test('tạm tính subtotal trong getCart và getSelectedCart không cộng các sách đã ngừng bán hoặc không khả dụng', function () {
    $cartService = app(CartService::class);
    $categoryA = Category::factory()->create(['is_active' => true]);
    $categoryB = Category::factory()->create(['is_active' => true]);

    $bookA = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $categoryA->id,
        'is_active' => true,
    ]);
    $coverA = BookCover::factory()->paperback()->create([
        'book_id' => $bookA->id,
        'price' => 150000,
        'stock' => 5,
    ]);

    $bookB = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $categoryB->id,
        'is_active' => true,
    ]);
    $coverB = BookCover::factory()->paperback()->create([
        'book_id' => $bookB->id,
        'price' => 90000,
        'stock' => 5,
    ]);

    $cartService->addItem($coverA->id, 2);
    $cartService->addItem($coverB->id, 1);

    expect($cartService->getCart()['subtotal'])->toBe(390000)
        ->and($cartService->getSelectedCart()['subtotal'])->toBe(390000);

    // Sách B ngừng bán (is_active = false) -> subtotal chỉ tính sách A (300000)
    $bookB->update(['is_active' => false]);
    $cartHiddenBook = $cartService->getCart();
    $selectedHiddenBook = $cartService->getSelectedCart();

    expect($cartHiddenBook['subtotal'])->toBe(300000)
        ->and($cartHiddenBook['total_quantity'])->toBe(3)
        ->and($cartHiddenBook['item_count'])->toBe(2)
        ->and($cartHiddenBook['has_issues'])->toBeTrue()
        ->and($cartHiddenBook['can_checkout'])->toBeFalse()
        ->and($selectedHiddenBook['subtotal'])->toBe(300000);

    // Danh mục của sách B bị ẩn -> subtotal vẫn chỉ tính sách A (300000)
    $bookB->update(['is_active' => true]);
    $categoryB->update(['is_active' => false]);
    expect($cartService->getCart()['subtotal'])->toBe(300000)
        ->and($cartService->getSelectedCart()['subtotal'])->toBe(300000);

    // Sách B hết hàng -> subtotal vẫn chỉ tính sách A (300000)
    $categoryB->update(['is_active' => true]);
    $coverB->update(['stock' => 0]);
    expect($cartService->getCart()['subtotal'])->toBe(300000)
        ->and($cartService->getSelectedCart()['subtotal'])->toBe(300000);
});
