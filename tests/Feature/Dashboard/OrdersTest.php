<?php

use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Tạo đơn hàng tối thiểu cho dashboard mà không cần đi qua checkout.
 *
 * @param  array<string, mixed>  $overrides
 */
function dashboardOrderFor(User $user, array $overrides = []): Order
{
    return Order::query()->create([
        'user_id' => $user->id,
        'recipient_name' => $user->name,
        'phone' => '0912345678',
        'shipping_address' => 'Số 1 Đại Cồ Việt, Hà Nội',
        'subtotal' => 100000,
        'shipping_fee' => 0,
        'total' => 100000,
        'payment_method' => Order::PAYMENT_COD,
        'payment_status' => 'unpaid',
        'status' => Order::STATUS_COMPLETED,
        ...$overrides,
    ]);
}

/**
 * Thêm $count dòng sách (mỗi dòng một sách riêng) vào đơn.
 */
function dashboardOrderItemsFor(Order $order, int $count = 1): void
{
    foreach (range(1, $count) as $index) {
        $book = Book::factory()->create();
        $cover = $book->covers()->firstOrFail();

        OrderItem::query()->create([
            'order_id' => $order->id,
            'book_id' => $book->id,
            'book_cover_id' => $cover->id,
            'book_title' => $book->title,
            'cover_type' => $cover->cover_type,
            'unit_price' => $cover->price,
            'quantity' => $index,
        ]);
    }
}

test('dashboard chỉ hiển thị đơn của chính khách đang đăng nhập', function () {
    $user = User::factory()->create();
    $mine = dashboardOrderFor($user);
    $other = dashboardOrderFor(User::factory()->create());

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee($mine->code)
        ->assertDontSee($other->code);
});

test('chi tiết đơn của người khác trả về 404', function () {
    $order = dashboardOrderFor(User::factory()->create());

    $this->actingAs(User::factory()->create())
        ->get(route('orders.show', $order))
        ->assertNotFound();
});

test('dashboard không phát sinh N+1 khi có nhiều đơn', function () {
    $single = User::factory()->create();
    dashboardOrderItemsFor(dashboardOrderFor($single), 2);

    $many = User::factory()->create();
    foreach (range(1, 3) as $ignored) {
        dashboardOrderItemsFor(dashboardOrderFor($many), 2);
    }

    $this->actingAs($single);
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('dashboard'))->assertOk();
    $singleCount = count(DB::getQueryLog());

    $this->actingAs($many);
    DB::flushQueryLog();
    $this->get(route('dashboard'))->assertOk();
    $manyCount = count(DB::getQueryLog());

    expect($manyCount)->toBe($singleCount);
});

test('hủy đơn đã xác nhận hiển thị lỗi trên trang chi tiết', function () {
    $user = User::factory()->create();
    $order = dashboardOrderFor($user, ['status' => Order::STATUS_CONFIRMED]);

    $response = $this->actingAs($user)
        ->from(route('orders.show', $order))
        ->followingRedirects()
        ->patch(route('orders.cancel', $order));

    $response->assertOk()->assertSee('liên hệ shop');

    expect($order->fresh()->status)->toBe(Order::STATUS_CONFIRMED);
});

// BUG-20: GET /orders không còn lỗi 405, chuyển sang tab "Đơn mua" của dashboard
test('GET /orders chuyển hướng khách đăng nhập sang tab đơn hàng và khách vãng lai sang đăng nhập', function () {
    // Chưa đăng nhập: middleware auth chuyển về trang đăng nhập
    $this->get('/orders')->assertRedirect(route('login'));

    $user = User::factory()->create();

    // Đã đăng nhập: về /dashboard, tab được flash vào session để dashboard mở đúng "Đơn mua"
    $this->actingAs($user)
        ->get('/orders')
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('dashboard_tab', 'don-mua');
});
