<?php

use App\Livewire\Checkout\AddressSelector;
use App\Models\Address;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Support\Str;
use Livewire\Livewire;

test('cart page renders completely in English when English locale is active', function () {
    $this->withSession(['locale' => 'en'])
        ->get(route('cart.index'))
        ->assertOk()
        ->assertSeeInOrder(['<title>', 'Cart -', '</title>'], false)
        ->assertSee('Your cart is empty')
        ->assertSee('Continue shopping')
        ->assertDontSee('Giỏ hàng của bạn');

    $user = User::factory()->create();
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Clean Architecture',
        'is_active' => true,
    ]);
    $cover = BookCover::factory()->create([
        'book_id' => $book->id,
        'cover_type' => BookCover::COVER_PAPERBACK,
        'price' => 88000,
        'stock' => 10,
    ]);

    $cart = Cart::query()->create(['user_id' => $user->id]);
    CartItem::query()->create([
        'cart_id' => $cart->id,
        'book_id' => $book->id,
        'book_cover_id' => $cover->id,
        'quantity' => 1,
    ]);

    $this->actingAs($user)
        ->withSession(['locale' => 'en'])
        ->get(route('cart.index'))
        ->assertOk()
        ->assertSeeInOrder(['<title>', 'Cart -', '</title>'], false)
        ->assertSee('Your cart')
        ->assertSee('1 book (1 item)')
        ->assertSee('Selected items (1)')
        ->assertSee('Unit price: 88.000 đ')
        ->assertSee('Order summary')
        ->assertSee('Proceed to checkout')
        ->assertSee('Continue shopping')
        ->assertDontSee('Giỏ hàng của bạn')
        ->assertDontSee('Tóm tắt đơn hàng')
        ->assertDontSee('Tiến hành thanh toán')
        ->assertDontSee('Đơn giá')
        ->assertDontSee('Phí vận chuyển')
        ->assertDontSee('Tiếp tục mua sắm');
});

test('checkout page and order success page render completely in English for both COD and Bank QR', function () {
    $user = User::factory()->create();
    $address = Address::factory()->create([
        'user_id' => $user->id,
        'recipient_name' => 'John Reader',
        'phone' => '0912345678',
        'is_default' => true,
    ]);

    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Domain-Driven Design',
        'is_active' => true,
    ]);
    $cover = BookCover::factory()->create([
        'book_id' => $book->id,
        'cover_type' => BookCover::COVER_HARDCOVER,
        'price' => 120000,
        'stock' => 10,
    ]);

    $cart = Cart::query()->create(['user_id' => $user->id]);
    CartItem::query()->create([
        'cart_id' => $cart->id,
        'book_id' => $book->id,
        'book_cover_id' => $cover->id,
        'quantity' => 1,
    ]);

    // Checkout page in English
    $this->actingAs($user)
        ->withSession(['locale' => 'en'])
        ->get(route('checkout.index'))
        ->assertOk()
        ->assertSeeInOrder(['<title>', 'Checkout -', '</title>'], false)
        ->assertSee('Checkout progress')
        ->assertSee('Shipping address')
        ->assertSee('Payment method')
        ->assertSee('Cash on delivery (COD)')
        ->assertSee('Bank transfer (static QR code)')
        ->assertSee('Order summary (1)')
        ->assertSee('Subtotal')
        ->assertSee('Shipping fee')
        ->assertSee('Total payment')
        ->assertSee('Place order')
        ->assertDontSee('Địa chỉ nhận hàng')
        ->assertDontSee('Phương thức thanh toán')
        ->assertDontSee('Tóm tắt đơn hàng')
        ->assertDontSee('Tổng thanh toán')
        ->assertDontSee('Đặt hàng');

    // AddressSelector validation in English
    app()->setLocale('en');
    Livewire::actingAs($user)
        ->test(AddressSelector::class)
        ->call('toggleCreateForm')
        ->set('recipientName', '')
        ->set('phone', '')
        ->set('province', '')
        ->set('ward', '')
        ->set('street', '')
        ->call('saveNewAddress')
        ->assertHasErrors(['recipientName', 'phone'])
        ->assertSee('Please enter recipient full name.')
        ->assertSee('Please enter shipping phone number.')
        ->assertDontSee('Vui lòng nhập');

    // Bank QR order success page in English
    $orderService = app(OrderService::class);
    $qrOrder = $orderService->placeOrder($user, $address->id, Order::PAYMENT_BANK_QR, null, (string) Str::uuid());

    $this->actingAs($user)
        ->withSession(['locale' => 'en'])
        ->get(route('orders.success', $qrOrder))
        ->assertOk()
        ->assertSeeInOrder(['<title>', 'Order placed successfully -', '</title>'], false)
        ->assertSee('Order placed successfully')
        ->assertSee('Bank transfer instructions (static QR code)')
        ->assertSee('Open your banking app on your phone and select Scan QR code.')
        ->assertSee('Order summary (1)')
        ->assertSee('Subtotal')
        ->assertSee('Shipping fee')
        ->assertSee('Total payment')
        ->assertSee('150.000 đ')
        ->assertDontSee('Tóm tắt đơn hàng')
        ->assertDontSee('Tạm tính')
        ->assertDontSee('Phí vận chuyển')
        ->assertDontSee('Tổng thanh toán')
        ->assertDontSee('Mở ứng dụng ngân hàng');

    // COD order success page in English
    $codCart = Cart::query()->firstOrCreate(['user_id' => $user->id]);
    CartItem::query()->create([
        'cart_id' => $codCart->id,
        'book_id' => $book->id,
        'book_cover_id' => $cover->id,
        'quantity' => 1,
    ]);
    $codOrder = $orderService->placeOrder($user, $address->id, Order::PAYMENT_COD, null, (string) Str::uuid());

    $this->actingAs($user)
        ->withSession(['locale' => 'en'])
        ->get(route('orders.success', $codOrder))
        ->assertOk()
        ->assertSee('Cash on delivery instructions (COD)')
        ->assertSee('Order summary (1)')
        ->assertDontSee('Tóm tắt đơn hàng')
        ->assertDontSee('Tổng thanh toán');
});
