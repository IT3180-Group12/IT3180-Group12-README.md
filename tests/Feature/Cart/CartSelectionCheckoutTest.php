<?php

use App\Livewire\Cart\CartPage;
use App\Models\Address;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Support\Str;
use Livewire\Livewire;

test('người dùng có thể tick chọn từng sách và tick chọn tất cả trên giỏ hàng với cả tiếng Việt và tiếng Anh', function () {
    $cartService = app(CartService::class);
    $category = Category::factory()->create(['is_active' => true]);

    $bookOne = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Clean Code',
        'is_active' => true,
    ]);
    $coverOne = BookCover::factory()->create([
        'book_id' => $bookOne->id,
        'cover_type' => BookCover::COVER_PAPERBACK,
        'price' => 100000,
        'stock' => 5,
    ]);

    $bookTwo = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Domain-Driven Design',
        'is_active' => true,
    ]);
    $coverTwo = BookCover::factory()->create([
        'book_id' => $bookTwo->id,
        'cover_type' => BookCover::COVER_HARDCOVER,
        'price' => 250000,
        'stock' => 5,
    ]);

    $cartService->addItem($coverOne->id, 1);
    $cartService->addItem($coverTwo->id, 2);

    // Mặc định chọn tất cả (2/2)
    $component = Livewire::test(CartPage::class)
        ->assertViewHas('allSelected', true)
        ->assertViewHas('someSelected', false)
        ->assertSee('Chọn tất cả (2/2)')
        ->assertSee('600.000 đ')
        ->assertSee('Tiến hành thanh toán (2)');

    // Bỏ tick cuốn thứ 2: tổng kết chỉ tính cuốn thứ 1, cuốn thứ 2 vẫn còn trong giỏ
    $component->call('toggleItemSelection', $coverTwo->id)
        ->assertViewHas('allSelected', false)
        ->assertViewHas('someSelected', true)
        ->assertSee('Chọn tất cả (1/2)')
        ->assertSee('100.000 đ')
        ->assertSee('Tiến hành thanh toán (1)');

    expect($cartService->getCart()['item_count'])->toBe(2)
        ->and($cartService->getSelectedCart()['item_count'])->toBe(1);

    // Tick lại chọn tất cả khi đang chọn một phần -> chọn 2/2; bấm thêm lần nữa -> bỏ chọn 0/2
    $component->call('toggleSelectAll')
        ->assertViewHas('allSelected', true)
        ->assertSee('Chọn tất cả (2/2)')
        ->assertSee('600.000 đ')
        ->call('toggleSelectAll')
        ->assertViewHas('allSelected', false)
        ->assertViewHas('someSelected', false)
        ->assertSee('Chọn tất cả (0/2)')
        ->assertSee('0 đ')
        ->assertSee('Hãy chọn ít nhất 1 cuốn sách để tiến hành thanh toán.')
        ->call('proceedToCheckout')
        ->assertSet('noticeType', 'warning')
        ->assertNoRedirect();

    // Bấm chọn tất cả lần nữa để chọn lại 2/2, kiểm tra giao diện tiếng Anh
    $component->call('toggleSelectAll')
        ->call('toggleItemSelection', $coverTwo->id);

    app()->setLocale('en');
    $cartService->setAllSelected(true);
    $cartService->toggleItemSelection($coverTwo->id);

    Livewire::test(CartPage::class)
        ->assertSee('Select all (1/2)')
        ->assertSee('Proceed to checkout (1)')
        ->assertSee('100.000 đ');

    // Thêm lại sách đang bị bỏ chọn bằng CartService::addItem sẽ tự động tick chọn lại
    $cartService->addItem($coverTwo->id, 1);
    expect($cartService->isCoverSelected($coverTwo->id))->toBeTrue();
});

test('bỏ chọn sản phẩm hết hàng cho phép thanh toán sản phẩm hợp lệ còn lại và giữ nguyên sản phẩm chưa chọn trong giỏ sau khi đặt hàng', function () {
    $cartService = app(CartService::class);
    $user = User::factory()->create();
    $address = Address::factory()->create([
        'user_id' => $user->id,
        'recipient_name' => 'Nguyễn Minh Khôi',
        'phone' => '0912345678',
        'is_default' => true,
    ]);

    $category = Category::factory()->create(['is_active' => true]);

    $validBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Refactoring',
        'is_active' => true,
    ]);
    $validCover = BookCover::factory()->create([
        'book_id' => $validBook->id,
        'cover_type' => BookCover::COVER_PAPERBACK,
        'price' => 150000,
        'stock' => 6,
    ]);

    $laterBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Design Patterns',
        'is_active' => true,
    ]);
    $laterCover = BookCover::factory()->create([
        'book_id' => $laterBook->id,
        'cover_type' => BookCover::COVER_HARDCOVER,
        'price' => 220000,
        'stock' => 4,
    ]);

    $this->actingAs($user);
    $cartService->addItem($validCover->id, 2, $user);
    $cartService->addItem($laterCover->id, 1, $user);

    // Cho laterCover hết hàng rồi bỏ tick khỏi lượt thanh toán này
    $laterCover->update(['stock' => 0]);

    $component = Livewire::test(CartPage::class)
        ->call('proceedToCheckout')
        ->assertSet('noticeType', 'error')
        ->assertNoRedirect()
        ->call('toggleItemSelection', $laterCover->id);

    // Khi đã bỏ chọn sách hết hàng, bấm thanh toán phải chuyển sang /checkout thành công
    $component->call('proceedToCheckout')
        ->assertRedirect(route('checkout.index'));

    // Trang thanh toán chỉ tổng hợp 1 cuốn Refactoring được chọn (không đưa Design Patterns vào form thanh toán)
    $this->actingAs($user)
        ->get(route('checkout.index'))
        ->assertOk()
        ->assertSee('Tóm tắt đơn hàng (1)')
        ->assertSee('Refactoring')
        ->assertSee('300.000 đ')
        ->assertSee('330.000 đ')
        ->assertSee('name="selected_cover_ids[]" value="'.$validCover->id.'"', false)
        ->assertDontSee('name="selected_cover_ids[]" value="'.$laterCover->id.'"', false);

    // Đặt hàng qua POST orders.store chỉ tạo đơn cho validCover, trừ kho validCover, giữ nguyên laterCover trong giỏ
    $response = $this->actingAs($user)->post(route('orders.store'), [
        'address_id' => $address->id,
        'payment_method' => Order::PAYMENT_COD,
        'note' => null,
        'checkout_token' => (string) Str::uuid(),
        'selected_cover_ids' => [$validCover->id],
    ]);

    $order = Order::query()->with('items')->latest('id')->firstOrFail();
    $response->assertRedirect(route('orders.success', $order));

    expect($order->subtotal)->toBe(300000)
        ->and($order->items)->toHaveCount(1)
        ->and($order->items->first()->book_cover_id)->toBe($validCover->id)
        ->and($order->items->first()->quantity)->toBe(2)
        ->and($validCover->fresh()->stock)->toBe(4)
        ->and($laterCover->fresh()->stock)->toBe(0);

    // Giỏ hàng vẫn còn nguyên laterCover chưa thanh toán
    $remainingCart = $cartService->getCart($user);
    expect($remainingCart['item_count'])->toBe(1)
        ->and($remainingCart['items'][0]['book_cover_id'])->toBe($laterCover->id);

    // Nếu cố vào /checkout khi chưa chọn sản phẩm nào thì quay về giỏ kèm thông báo
    $cartService->setAllSelected(false, $user);

    $this->actingAs($user)
        ->get(route('checkout.index'))
        ->assertRedirect(route('cart.index'))
        ->assertSessionHas('checkout_notice');
});

test('đặt hàng báo lỗi nếu một sản phẩm đã chọn bị xóa khỏi giỏ hàng ở tab khác trước khi xác nhận', function () {
    $cartService = app(CartService::class);
    $category = Category::factory()->create(['is_active' => true]);

    $bookOne = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Clean Code',
        'is_active' => true,
    ]);
    $coverOne = BookCover::factory()->create([
        'book_id' => $bookOne->id,
        'cover_type' => BookCover::COVER_PAPERBACK,
        'price' => 100000,
        'stock' => 5,
    ]);

    $bookTwo = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Refactoring',
        'is_active' => true,
    ]);
    $coverTwo = BookCover::factory()->create([
        'book_id' => $bookTwo->id,
        'cover_type' => BookCover::COVER_PAPERBACK,
        'price' => 150000,
        'stock' => 5,
    ]);

    $user = User::factory()->create();
    $address = Address::factory()->create([
        'user_id' => $user->id,
        'is_default' => true,
    ]);

    $cartService->addItem($coverOne->id, 1, $user);
    $cartService->addItem($coverTwo->id, 1, $user);

    // Tab khác xóa coverTwo khỏi giỏ hàng ngay trước khi tab thanh toán bấm Đặt hàng
    $cartService->removeItem($coverTwo->id, $user);

    $response = $this->actingAs($user)->post(route('orders.store'), [
        'address_id' => $address->id,
        'payment_method' => Order::PAYMENT_COD,
        'note' => null,
        'checkout_token' => (string) Str::uuid(),
        'selected_cover_ids' => [$coverOne->id, $coverTwo->id],
    ]);

    $response->assertSessionHasErrors('order');

    expect(Order::query()->count())->toBe(0)
        ->and($coverOne->fresh()->stock)->toBe(5)
        ->and($coverTwo->fresh()->stock)->toBe(5);
});
