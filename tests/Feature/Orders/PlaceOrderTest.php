<?php

use App\Exceptions\OrderPlacementException;
use App\Models\Address;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\BookCoverService;
use App\Services\OrderService;
use Illuminate\Support\Carbon;

/**
 * Tạo khách có địa chỉ và giỏ hàng; $lines = [[giá, tồn kho, số lượng trong giỏ], ...].
 *
 * @param  list<array{int, int, int}>  $lines
 * @return array{user: User, address: Address, covers: list<BookCover>}
 */
function customerWithCart(array $lines): array
{
    $user = User::factory()->create();
    $address = Address::factory()->create(['user_id' => $user->id, 'is_default' => true]);
    $category = Category::factory()->create(['is_active' => true]);
    $cart = Cart::query()->create(['user_id' => $user->id]);

    $covers = [];
    foreach ($lines as [$price, $stock, $quantity]) {
        $book = Book::factory()->create([
            'category_id' => $category->id,
            'price' => $price,
            'stock' => $stock,
            'cover_type' => 'paperback',
        ]);
        $cover = $book->covers()->firstOrFail();

        CartItem::query()->create([
            'cart_id' => $cart->id,
            'book_id' => $book->id,
            'book_cover_id' => $cover->id,
            'quantity' => $quantity,
        ]);

        $covers[] = $cover;
    }

    return ['user' => $user, 'address' => $address, 'covers' => $covers];
}

beforeEach(function () {
    Carbon::setTestNow('2026-12-01 03:00:00'); // 10h sáng 01/12 giờ Việt Nam
});

afterEach(function () {
    Carbon::setTestNow();
});

// ───────────── Phần 1: OrderService ─────────────

test('đặt hàng thành công: tạo đơn, snapshot, trừ kho, ghi lịch sử kho và xóa giỏ', function () {
    ['user' => $user, 'address' => $address, 'covers' => [$a, $b]] = customerWithCart([
        [100000, 10, 2],
        [50000, 5, 1],
    ]);

    $order = app(OrderService::class)->placeOrder($user, $address->id, Order::PAYMENT_COD, 'Giao giờ hành chính', 'token-1');

    expect($order->code)->toBe('BS2612010001')
        ->and($order->status)->toBe(Order::STATUS_PENDING)
        ->and($order->subtotal)->toBe(250000)
        ->and($order->shipping_fee)->toBe(30000)
        ->and($order->total)->toBe(280000)
        ->and($order->recipient_name)->toBe($address->recipient_name)
        ->and($order->items)->toHaveCount(2);

    expect($a->refresh()->stock)->toBe(8)
        ->and($b->refresh()->stock)->toBe(4)
        ->and((int) StockMovement::query()->where('order_id', $order->id)->where('type', 'sale')->sum('quantity_change'))->toBe(-3)
        ->and(CartItem::query()->count())->toBe(0);
});

test('chi tiết đơn giữ nguyên snapshot khi sách và địa chỉ gốc bị sửa sau đó (BR-06)', function () {
    ['user' => $user, 'address' => $address, 'covers' => [$cover]] = customerWithCart([[120000, 5, 1]]);
    $originalTitle = $cover->book->title;

    $order = app(OrderService::class)->placeOrder($user, $address->id, Order::PAYMENT_BANK_QR, null, 'token-1');

    $cover->book->update(['title' => 'Tên mới']);
    app(BookCoverService::class)->upsertCover($cover->book, 'paperback', 999000, 5);
    $address->update(['street' => 'Địa chỉ mới']);

    $item = $order->fresh('items')->items->first();
    expect($item->book_title)->toBe($originalTitle)
        ->and($item->unit_price)->toBe(120000)
        ->and($order->fresh()->shipping_address)->not->toContain('Địa chỉ mới');
});

test('thiếu hàng thì rollback toàn bộ và báo rõ sách nào thiếu', function () {
    ['user' => $user, 'address' => $address, 'covers' => [$ok, $short]] = customerWithCart([
        [100000, 10, 2],
        [50000, 1, 3],
    ]);

    try {
        app(OrderService::class)->placeOrder($user, $address->id, Order::PAYMENT_COD, null, 'token-1');
        $this->fail('Phải ném OrderPlacementException');
    } catch (OrderPlacementException $exception) {
        expect($exception->problems)->toHaveCount(1)
            ->and($exception->problems[0])->toContain($short->book->title)
            ->and($exception->problems[0])->toContain('chỉ còn 1 cuốn');
    }

    expect(Order::query()->count())->toBe(0)
        ->and($ok->refresh()->stock)->toBe(10)
        ->and($short->refresh()->stock)->toBe(1)
        ->and(CartItem::query()->count())->toBe(2);
});

test('hai khách cùng đặt cuốn cuối cùng: chỉ một đơn thành công, tồn kho không âm', function () {
    ['user' => $first, 'address' => $firstAddress, 'covers' => [$cover]] = customerWithCart([[80000, 1, 1]]);

    $second = User::factory()->create();
    $secondAddress = Address::factory()->create(['user_id' => $second->id]);
    $secondCart = Cart::query()->create(['user_id' => $second->id]);
    CartItem::query()->create(['cart_id' => $secondCart->id, 'book_id' => $cover->book_id, 'book_cover_id' => $cover->id, 'quantity' => 1]);

    app(OrderService::class)->placeOrder($first, $firstAddress->id, Order::PAYMENT_COD, null, 'token-a');

    expect(fn () => app(OrderService::class)->placeOrder($second, $secondAddress->id, Order::PAYMENT_COD, null, 'token-b'))
        ->toThrow(OrderPlacementException::class);

    expect(Order::query()->count())->toBe(1)
        ->and($cover->refresh()->stock)->toBe(0);
});

test('sách bị ẩn hoặc danh mục bị ẩn thì không đặt được (BR-08, BR-09)', function () {
    ['user' => $user, 'address' => $address, 'covers' => [$cover]] = customerWithCart([[90000, 5, 1]]);
    $cover->book->category->update(['is_active' => false]);

    expect(fn () => app(OrderService::class)->placeOrder($user, $address->id, Order::PAYMENT_COD, null, 'token-1'))
        ->toThrow(OrderPlacementException::class);

    expect(Order::query()->count())->toBe(0)
        ->and($cover->refresh()->stock)->toBe(5);
});

test('giỏ trống, địa chỉ của người khác hoặc phương thức sai đều bị từ chối', function () {
    ['user' => $user, 'address' => $address] = customerWithCart([[90000, 5, 1]]);
    $otherAddress = Address::factory()->create();
    $service = app(OrderService::class);

    expect(fn () => $service->placeOrder($user, $otherAddress->id, Order::PAYMENT_COD, null, 't1'))
        ->toThrow(OrderPlacementException::class, 'Địa chỉ nhận hàng không hợp lệ.');
    expect(fn () => $service->placeOrder($user, $address->id, 'momo', null, 't2'))
        ->toThrow(OrderPlacementException::class, 'Phương thức thanh toán không hợp lệ.');

    $emptyUser = User::factory()->create();
    $emptyAddress = Address::factory()->create(['user_id' => $emptyUser->id]);
    expect(fn () => $service->placeOrder($emptyUser, $emptyAddress->id, Order::PAYMENT_COD, null, 't3'))
        ->toThrow(OrderPlacementException::class, 'Giỏ hàng đang trống.');

    expect(Order::query()->count())->toBe(0);
});

test('gửi lại cùng checkout token không tạo đơn thứ hai và không trừ kho hai lần', function () {
    ['user' => $user, 'address' => $address, 'covers' => [$cover]] = customerWithCart([[90000, 5, 2]]);
    $service = app(OrderService::class);

    $first = $service->placeOrder($user, $address->id, Order::PAYMENT_COD, null, 'same-token');
    $again = $service->placeOrder($user, $address->id, Order::PAYMENT_COD, null, 'same-token');

    expect($again->id)->toBe($first->id)
        ->and(Order::query()->count())->toBe(1)
        ->and($cover->refresh()->stock)->toBe(3);
});

test('mã đơn tăng dần trong ngày theo giờ Việt Nam (BR-10)', function () {
    $service = app(OrderService::class);

    ['user' => $u1, 'address' => $a1] = customerWithCart([[10000, 5, 1]]);
    ['user' => $u2, 'address' => $a2] = customerWithCart([[10000, 5, 1]]);

    expect($service->placeOrder($u1, $a1->id, Order::PAYMENT_COD, null, 'x1')->code)->toBe('BS2612010001')
        ->and($service->placeOrder($u2, $a2->id, Order::PAYMENT_COD, null, 'x2')->code)->toBe('BS2612010002');

    Carbon::setTestNow('2026-12-01 17:30:00'); // 00h30 ngày 02/12 giờ Việt Nam
    ['user' => $u3, 'address' => $a3] = customerWithCart([[10000, 5, 1]]);
    expect($service->placeOrder($u3, $a3->id, Order::PAYMENT_COD, null, 'x3')->code)->toBe('BS2612020001');
});

// ───────────── Phần 2: HTTP (route + FormRequest + controller) ─────────────

test('khách chưa đăng nhập bấm đặt hàng thì bị chuyển về trang đăng nhập', function () {
    $this->post(route('orders.store'), [])->assertRedirect(route('login'));

    expect(Order::query()->count())->toBe(0);
});

test('đặt hàng qua HTTP thành công thì chuyển sang trang thành công của đúng đơn', function () {
    ['user' => $user, 'address' => $address] = customerWithCart([[100000, 5, 1]]);

    $response = $this->actingAs($user)->post(route('orders.store'), [
        'address_id' => $address->id,
        'payment_method' => Order::PAYMENT_COD,
        'note' => 'Gọi trước khi giao',
        'checkout_token' => 'http-token-1',
    ]);

    $order = Order::query()->sole();
    $response->assertRedirect(route('orders.success', $order));
    expect($order->note)->toBe('Gọi trước khi giao');

    $this->actingAs($user)->get(route('orders.success', $order))
        ->assertOk()
        ->assertSee($order->code);
});

test('thiếu hàng qua HTTP thì quay lại trang trước kèm lỗi, không tạo đơn', function () {
    ['user' => $user, 'address' => $address, 'covers' => [$cover]] = customerWithCart([[100000, 1, 3]]);

    $this->actingAs($user)
        ->from(route('books.index'))
        ->post(route('orders.store'), [
            'address_id' => $address->id,
            'payment_method' => Order::PAYMENT_COD,
            'checkout_token' => 'http-token-1',
        ])
        ->assertRedirect(route('books.index'))
        ->assertSessionHasErrors('order');

    expect(Order::query()->count())->toBe(0)
        ->and($cover->refresh()->stock)->toBe(1);
});

test('phương thức sai hoặc ghi chú quá 500 ký tự thì bị chặn ở FormRequest', function () {
    ['user' => $user, 'address' => $address] = customerWithCart([[100000, 5, 1]]);

    $this->actingAs($user)->post(route('orders.store'), [
        'address_id' => $address->id,
        'payment_method' => 'momo',
        'note' => str_repeat('a', 501),
        'checkout_token' => 'http-token-1',
    ])->assertSessionHasErrors(['payment_method', 'note']);

    expect(Order::query()->count())->toBe(0);
});

test('bấm đặt hàng hai lần với cùng token chỉ tạo một đơn', function () {
    ['user' => $user, 'address' => $address, 'covers' => [$cover]] = customerWithCart([[100000, 5, 1]]);
    $payload = [
        'address_id' => $address->id,
        'payment_method' => Order::PAYMENT_COD,
        'checkout_token' => 'http-token-1',
    ];

    $first = $this->actingAs($user)->post(route('orders.store'), $payload);
    $second = $this->actingAs($user)->post(route('orders.store'), $payload);

    $order = Order::query()->sole();
    $first->assertRedirect(route('orders.success', $order));
    $second->assertRedirect(route('orders.success', $order));
    expect($cover->refresh()->stock)->toBe(4);
});

test('khách khác mở trang thành công của đơn không phải của mình thì nhận 404', function () {
    ['user' => $owner, 'address' => $address] = customerWithCart([[100000, 5, 1]]);
    $order = app(OrderService::class)->placeOrder($owner, $address->id, Order::PAYMENT_COD, null, 'token-1');

    $this->actingAs(User::factory()->create())
        ->get(route('orders.success', $order))
        ->assertNotFound();
});
