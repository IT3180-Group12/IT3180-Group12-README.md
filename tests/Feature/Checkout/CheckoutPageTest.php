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
use App\Services\CartService;
use App\Services\OrderService;
use Livewire\Livewire;

test('khách chưa đăng nhập truy cập trang thanh toán sẽ chuyển về đăng nhập và giữ url dự định', function () {
    $this->get(route('checkout.index'))
        ->assertRedirect(route('login'));

    expect(session('url.intended'))->toBe(route('checkout.index'));
});

test('giỏ hàng trống khi truy cập trang thanh toán sẽ quay về giỏ hàng kèm thông báo', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('checkout.index'))
        ->assertRedirect(route('cart.index'))
        ->assertSessionHas('checkout_notice');
});

test('giỏ hàng có sách ẩn hoặc vượt tồn kho bị chặn vào trang thanh toán', function () {
    ['user' => $user, 'covers' => [$cover]] = customerWithCart([[120000, 1, 3]]);

    $this->actingAs($user)
        ->get(route('checkout.index'))
        ->assertRedirect(route('cart.index'))
        ->assertSessionHas('checkout_error');

    // Cho tồn kho đủ nhưng ẩn sách
    $cover->update(['stock' => 10]);
    $cover->book->update(['is_active' => false]);

    $this->actingAs($user)
        ->get(route('checkout.index'))
        ->assertRedirect(route('cart.index'))
        ->assertSessionHas('checkout_error');
});

test('trang thanh toán hiển thị đúng sản phẩm, loại bìa, địa chỉ mặc định, phí vận chuyển và tổng tiền', function () {
    $user = User::factory()->create();
    $defaultAddress = Address::factory()->create([
        'user_id' => $user->id,
        'recipient_name' => 'Nguyễn Văn Mặc Định',
        'phone' => '0912345678',
        'is_default' => true,
    ]);
    $secondaryAddress = Address::factory()->create([
        'user_id' => $user->id,
        'recipient_name' => 'Trần Thị Phụ',
        'is_default' => false,
    ]);

    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Kiến trúc Phần mềm Thực chiến',
        'is_active' => true,
    ]);
    $cover = BookCover::factory()->create([
        'book_id' => $book->id,
        'cover_type' => BookCover::COVER_HARDCOVER,
        'price' => 240000,
        'stock' => 8,
    ]);

    $cart = Cart::query()->create(['user_id' => $user->id]);
    CartItem::query()->create([
        'cart_id' => $cart->id,
        'book_id' => $book->id,
        'book_cover_id' => $cover->id,
        'quantity' => 2,
    ]);

    $response = $this->actingAs($user)->get(route('checkout.index'));

    $response->assertOk()
        ->assertSee('Thanh toán')
        ->assertSee('Kiến trúc Phần mềm Thực chiến')
        ->assertSee('Bìa cứng')
        ->assertSee('480.000 đ')
        ->assertSee('30.000 đ')
        ->assertSee('510.000 đ')
        ->assertSee('Nguyễn Văn Mặc Định')
        ->assertSee('Trần Thị Phụ')
        ->assertSee('name="address_id" value="'.$defaultAddress->id.'"', false)
        ->assertSee('name="checkout_token"', false)
        ->assertSee('name="payment_method"', false)
        ->assertSee('name="note"', false);

    expect($secondaryAddress->is_default)->toBeFalse();
});

test('livewire AddressSelector tự mở form khi chưa có địa chỉ và lưu địa chỉ đầu tiên làm mặc định', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(AddressSelector::class)
        ->assertSet('showCreateForm', true)
        ->assertSet('selectedAddressId', null)
        ->set('recipientName', 'Lê Minh Tuấn')
        ->set('phone', '0987654321')
        ->set('province', 'Hà Nội')
        ->set('district', '')
        ->set('ward', 'Phường Bách Khoa')
        ->set('street', 'Số 1 Đại Cồ Việt')
        ->call('saveNewAddress')
        ->assertHasNoErrors()
        ->assertSet('showCreateForm', false)
        ->assertDispatched('checkout-address-selected');

    $saved = $user->addresses()->firstOrFail();

    expect($saved->recipient_name)->toBe('Lê Minh Tuấn')
        ->and($saved->district)->toBeNull()
        ->and($saved->is_default)->toBeTrue();
});

test('livewire AddressSelector kiểm tra số điện thoại Việt Nam và chặn chọn địa chỉ của người khác', function () {
    $user = User::factory()->create();
    $ownAddress = Address::factory()->create(['user_id' => $user->id, 'is_default' => true]);
    $otherUser = User::factory()->create();
    $otherAddress = Address::factory()->create(['user_id' => $otherUser->id, 'is_default' => true]);

    Livewire::actingAs($user)
        ->test(AddressSelector::class)
        ->assertSet('selectedAddressId', $ownAddress->id)
        ->call('selectAddress', $otherAddress->id)
        ->assertSet('selectedAddressId', $ownAddress->id)
        ->call('toggleCreateForm')
        ->set('recipientName', 'Khách Hàng')
        ->set('phone', '0123456789')
        ->set('province', 'Hà Nội')
        ->set('ward', 'Phường Bách Khoa')
        ->set('street', 'Số 1 Đại Cồ Việt')
        ->call('saveNewAddress')
        ->assertHasErrors(['phone']);
});

test('livewire AddressSelector thêm địa chỉ thứ hai không ghi đè mặc định nhưng chọn ngay cho đơn hiện tại', function () {
    $user = User::factory()->create();
    $first = Address::factory()->create(['user_id' => $user->id, 'is_default' => true]);

    $component = Livewire::actingAs($user)
        ->test(AddressSelector::class)
        ->call('toggleCreateForm')
        ->set('recipientName', 'Người Nhận Mới')
        ->set('phone', '0901234567')
        ->set('province', 'TP. Hồ Chí Minh')
        ->set('district', 'Quận 1')
        ->set('ward', 'Phường Bến Nghé')
        ->set('street', '12 Lê Lợi')
        ->call('saveNewAddress')
        ->assertHasNoErrors()
        ->assertDispatched('checkout-address-selected');

    $second = $user->addresses()->where('id', '!=', $first->id)->firstOrFail();

    expect($first->refresh()->is_default)->toBeTrue()
        ->and($second->is_default)->toBeFalse();

    $component->assertSet('selectedAddressId', $second->id);
});

test('luồng đặt hàng hoàn chỉnh từ trang thanh toán sang trang đặt hàng thành công', function () {
    ['user' => $user, 'address' => $address, 'covers' => [$cover]] = customerWithCart([[150000, 5, 2]]);

    $checkoutResponse = $this->actingAs($user)->get(route('checkout.index'));
    $checkoutResponse->assertOk();

    preg_match('/name="checkout_token"\s+value="([^"]+)"/', (string) $checkoutResponse->getContent(), $matches);
    $token = $matches[1] ?? '';
    expect($token)->not->toBe('');

    $placeResponse = $this->actingAs($user)->post(route('orders.store'), [
        'address_id' => $address->id,
        'payment_method' => Order::PAYMENT_BANK_QR,
        'note' => 'Giao giờ hành chính giúp mình',
        'checkout_token' => $token,
    ]);

    $order = Order::query()->with('items')->sole();
    $placeResponse->assertRedirect(route('orders.success', $order));

    expect($cover->refresh()->stock)->toBe(3)
        ->and(app(CartService::class)->getTotalQuantity($user))->toBe(0);

    $this->actingAs($user)
        ->get(route('orders.success', $order))
        ->assertOk()
        ->assertSee('Đặt hàng thành công')
        ->assertSee($order->code)
        ->assertSee($address->recipient_name)
        ->assertSee('Giao giờ hành chính giúp mình')
        ->assertSee('Hướng dẫn chuyển khoản ngân hàng (Mã QR tĩnh)')
        ->assertSee('images/qr-bank.png')
        ->assertSee('MB Bank')
        ->assertSee('0812942820')
        ->assertSee('NGHIEM MINH KHOI')
        ->assertSee('Bìa mềm')
        ->assertSee('330.000 đ');
});

test('trang đặt hàng thành công thoát mã HTML tránh XSS và chặn người dùng khác', function () {
    $owner = User::factory()->create();
    $address = Address::factory()->create([
        'user_id' => $owner->id,
        'recipient_name' => '<script>alert("xss-name")</script>',
        'is_default' => true,
    ]);

    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create([
        'category_id' => $category->id,
        'price' => 100000,
        'stock' => 4,
        'cover_type' => BookCover::COVER_PAPERBACK,
    ]);
    $cover = $book->covers()->firstOrFail();

    $cart = Cart::query()->create(['user_id' => $owner->id]);
    CartItem::query()->create([
        'cart_id' => $cart->id,
        'book_id' => $book->id,
        'book_cover_id' => $cover->id,
        'quantity' => 1,
    ]);

    $order = app(OrderService::class)->placeOrder(
        $owner,
        $address->id,
        Order::PAYMENT_COD,
        '<img src=x onerror=alert(1)>',
        'xss-check-token',
    );

    $this->actingAs($owner)
        ->get(route('orders.success', $order))
        ->assertOk()
        ->assertDontSee('<script>alert("xss-name")</script>', false)
        ->assertDontSee('<img src=x onerror=alert(1)>', false)
        ->assertSee('Hướng dẫn thanh toán khi nhận hàng (COD)');

    $this->actingAs(User::factory()->create())
        ->get(route('orders.success', $order))
        ->assertNotFound();
});
