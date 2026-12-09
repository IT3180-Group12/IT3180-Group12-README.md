<?php

use App\Models\Address;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;

/**
 * Tạo khách + địa chỉ + giỏ và đặt một đơn "Chờ xác nhận" qua OrderService.
 *
 * @param  list<array{int, int, int}>  $lines  [giá, tồn kho, số lượng]
 * @return array{user: User, address: Address, order: Order, covers: list<BookCover>}
 */
function checkoutPendingOrder(array $lines = [[100000, 10, 1]]): array
{
    $user = User::factory()->create();
    $address = Address::factory()->create([
        'user_id' => $user->id,
        'is_default' => true,
        'recipient_name' => 'Người nhận ban đầu',
        'phone' => '0912345678',
        'street' => 'Số 1 Đại Cồ Việt',
        'ward' => 'Phường Bách Khoa',
        'province' => 'Hà Nội',
    ]);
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

    $order = app(OrderService::class)->placeOrder($user, $address->id, Order::PAYMENT_COD, null, 'token-'.$user->id);

    return ['user' => $user, 'address' => $address, 'order' => $order, 'covers' => $covers];
}

test('guest is redirected to login from order detail', function () {
    $data = checkoutPendingOrder();

    $this->get(route('orders.show', $data['order']))->assertRedirect(route('login'));
});

test('another users order detail returns 404', function () {
    $data = checkoutPendingOrder();
    $intruder = User::factory()->create();

    $this->actingAs($intruder)
        ->get(route('orders.show', $data['order']))
        ->assertNotFound();
});

test('order detail shows snapshot data even after book price and default address change', function () {
    $data = checkoutPendingOrder([[120000, 5, 1]]);
    $order = $data['order'];
    $item = $order->items->first();
    $snapshotTitle = $item->book_title;
    $snapshotPrice = number_format($item->unit_price, 0, ',', '.').' đ';
    $snapshotAddress = $order->shipping_address;

    $data['covers'][0]->update(['price' => 999000]);
    $data['address']->update(['street' => 'Địa chỉ mới 999', 'recipient_name' => 'Người nhận mới']);

    $this->actingAs($data['user'])
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee($snapshotTitle)
        ->assertSee($snapshotPrice)
        ->assertSee($snapshotAddress)
        ->assertDontSee('Địa chỉ mới 999')
        ->assertDontSee('Người nhận mới')
        ->assertDontSee('999.000 đ');
});

test('cancel button is visible only for pending orders', function () {
    $pending = checkoutPendingOrder();

    $this->actingAs($pending['user'])
        ->get(route('orders.show', $pending['order']))
        ->assertSee('Hủy đơn hàng');

    $confirmed = checkoutPendingOrder();
    $confirmed['order']->update(['status' => Order::STATUS_CONFIRMED]);

    $this->actingAs($confirmed['user'])
        ->get(route('orders.show', $confirmed['order']))
        ->assertDontSee('Hủy đơn hàng');
});

test('cancelling from the detail page restores stock exactly once', function () {
    $data = checkoutPendingOrder([[100000, 10, 2]]);
    $order = $data['order'];
    $cover = $data['covers'][0];

    expect($cover->refresh()->stock)->toBe(8);

    $this->actingAs($data['user'])
        ->from(route('orders.show', $order))
        ->patch(route('orders.cancel', $order))
        ->assertRedirect(route('orders.show', $order))
        ->assertSessionHas('status');

    expect($order->refresh()->status)->toBe(Order::STATUS_CANCELLED)
        ->and($cover->refresh()->stock)->toBe(10);

    $this->actingAs($data['user'])
        ->from(route('orders.show', $order))
        ->patch(route('orders.cancel', $order))
        ->assertSessionHasErrors('order');

    expect($cover->refresh()->stock)->toBe(10);
});

test('a cancelled order shows the cancelled badge and no timeline', function () {
    $data = checkoutPendingOrder();
    $data['order']->update(['status' => Order::STATUS_CANCELLED]);

    $this->actingAs($data['user'])
        ->get(route('orders.show', $data['order']))
        ->assertOk()
        ->assertSee('Đã hủy')
        ->assertDontSee('Đang giao hàng')
        ->assertDontSee('Hoàn thành');
});
