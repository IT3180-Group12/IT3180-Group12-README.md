<?php

use App\Exceptions\OrderStatusTransitionException;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Orders\Index as OrdersIndex;
use App\Livewire\Admin\Orders\Show as OrdersShow;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\OrderStatusService;
use Livewire\Livewire;

/**
 * Tạo 1 đơn (kèm 1 dòng sách nếu truyền $cover) cho test admin.
 *
 * @param  array<string, mixed>  $overrides
 */
function adminTestOrder(array $overrides = [], ?BookCover $cover = null, int $quantity = 1): Order
{
    static $sequence = 0;
    $sequence++;

    $order = Order::query()->create(array_merge([
        'code' => 'BS261213'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
        'user_id' => User::factory()->create()->id,
        'recipient_name' => 'Khách '.$sequence,
        'phone' => '09000000'.str_pad((string) $sequence, 2, '0', STR_PAD_LEFT),
        'shipping_address' => 'Hà Nội',
        'subtotal' => 100000,
        'shipping_fee' => 20000,
        'total' => 120000,
        'payment_method' => Order::PAYMENT_COD,
        'payment_status' => Order::PAYMENT_STATUS_UNPAID,
        'status' => Order::STATUS_PENDING,
    ], $overrides));

    if ($cover instanceof BookCover) {
        OrderItem::query()->create([
            'order_id' => $order->id,
            'book_cover_id' => $cover->id,
            'book_title' => $cover->book->title,
            'unit_price' => $cover->price,
            'quantity' => $quantity,
        ]);
    }

    return $order;
}

function adminTestCover(int $stock = 8, int $price = 120000): BookCover
{
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create([
        'category_id' => $category->id,
        'price' => $price,
        'stock' => $stock,
        'cover_type' => 'paperback',
    ]);

    return $book->covers()->firstOrFail();
}

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

// ---------- OrderStatusService ----------

test('hủy đơn: hoàn kho từng loại bìa và ghi nhật ký kho cancel_return', function () {
    $cover = adminTestCover(stock: 8);
    $order = adminTestOrder(cover: $cover, quantity: 3);

    app(OrderStatusService::class)->transition($order, Order::STATUS_CANCELLED, $this->admin->id);

    expect($order->fresh()->status)->toBe(Order::STATUS_CANCELLED)
        ->and($cover->fresh()->stock)->toBe(11);

    $this->assertDatabaseHas(StockMovement::class, [
        'book_cover_id' => $cover->id,
        'order_id' => $order->id,
        'type' => 'cancel_return',
        'quantity_change' => 3,
        'user_id' => $this->admin->id,
    ]);
});

test('hủy đơn đã thanh toán: chuyển sang đã hoàn tiền', function () {
    $order = adminTestOrder(['payment_method' => Order::PAYMENT_BANK_QR, 'payment_status' => Order::PAYMENT_STATUS_PAID]);

    app(OrderStatusService::class)->transition($order, Order::STATUS_CANCELLED, $this->admin->id);

    expect($order->fresh()->payment_status)->toBe(Order::PAYMENT_STATUS_REFUNDED);
});

test('hoàn thành đơn COD chưa thu tiền: tự đánh dấu đã thanh toán', function () {
    $order = adminTestOrder(['status' => Order::STATUS_SHIPPING]);

    app(OrderStatusService::class)->transition($order, Order::STATUS_COMPLETED, $this->admin->id);

    expect($order->fresh())
        ->status->toBe(Order::STATUS_COMPLETED)
        ->payment_status->toBe(Order::PAYMENT_STATUS_PAID);
});

test('chuyển trạng thái sai thứ tự bị từ chối, đơn giữ nguyên', function (string $from, string $to) {
    $order = adminTestOrder(['status' => $from]);

    expect(fn () => app(OrderStatusService::class)->transition($order, $to, $this->admin->id))
        ->toThrow(OrderStatusTransitionException::class);

    expect($order->fresh()->status)->toBe($from);
})->with([
    'hoàn thành → chờ xác nhận' => [Order::STATUS_COMPLETED, Order::STATUS_PENDING],
    'đã hủy → đã xác nhận' => [Order::STATUS_CANCELLED, Order::STATUS_CONFIRMED],
    'chờ xác nhận → hoàn thành (nhảy cóc)' => [Order::STATUS_PENDING, Order::STATUS_COMPLETED],
    'đang giao → hủy' => [Order::STATUS_SHIPPING, Order::STATUS_CANCELLED],
]);

// ---------- Trang Tổng quan ----------

test('tổng quan: doanh thu chỉ tính tiền hàng của đơn hoàn thành (BR-12)', function () {
    adminTestOrder(['status' => Order::STATUS_COMPLETED, 'subtotal' => 200000, 'shipping_fee' => 30000, 'total' => 230000]);
    adminTestOrder(['status' => Order::STATUS_PENDING, 'subtotal' => 500000, 'shipping_fee' => 25000, 'total' => 525000]);
    adminTestOrder(['status' => Order::STATUS_SHIPPING]);

    Livewire::actingAs($this->admin)
        ->test(Dashboard::class)
        ->assertViewHas('totalRevenue', 200000)
        ->assertViewHas('totalOrdersCount', 3)
        ->assertViewHas('pendingCount', 1)
        ->assertViewHas('inProgressCount', 1);
});

// ---------- Danh sách đơn ----------

test('danh sách đơn: lọc theo trạng thái và tìm theo mã/SĐT', function () {
    $pending = adminTestOrder(['status' => Order::STATUS_PENDING, 'phone' => '0911222333']);
    $completed = adminTestOrder(['status' => Order::STATUS_COMPLETED]);

    Livewire::actingAs($this->admin)
        ->test(OrdersIndex::class)
        ->assertSee($pending->code)
        ->assertSee($completed->code)
        ->set('status', Order::STATUS_PENDING)
        ->assertSee($pending->code)
        ->assertDontSee($completed->code)
        ->set('status', 'all')
        ->set('search', '0911222333')
        ->assertSee($pending->code)
        ->assertDontSee($completed->code);
});

test('danh sách đơn: phân trang 20 đơn/trang', function () {
    foreach (range(1, 21) as $i) {
        adminTestOrder();
    }

    Livewire::actingAs($this->admin)
        ->test(OrdersIndex::class)
        ->assertViewHas('orders', fn ($orders) => $orders->count() === 20 && $orders->total() === 21);
});

test('danh sách đơn: đổi trạng thái nhanh và báo lỗi khi chuyển sai', function () {
    $order = adminTestOrder();

    Livewire::actingAs($this->admin)
        ->test(OrdersIndex::class)
        ->call('updateStatus', $order->id, Order::STATUS_CONFIRMED)
        ->assertSet('feedbackType', 'success')
        ->call('updateStatus', $order->id, Order::STATUS_PENDING)
        ->assertSet('feedbackType', 'error');

    expect($order->fresh()->status)->toBe(Order::STATUS_CONFIRMED);
});

// ---------- Chi tiết đơn ----------

test('chi tiết đơn: mở theo mã đơn, hiện sách đã đặt và đổi được trạng thái', function () {
    $cover = adminTestCover();
    $order = adminTestOrder(cover: $cover, quantity: 2);

    $this->actingAs($this->admin)
        ->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertSee($order->code)
        ->assertSee($cover->book->title);

    Livewire::actingAs($this->admin)
        ->test(OrdersShow::class, ['order' => $order])
        ->call('updateStatus', $order->id, Order::STATUS_CANCELLED)
        ->assertSet('feedbackType', 'success');

    expect($order->fresh()->status)->toBe(Order::STATUS_CANCELLED);
});

// ---------- Phân quyền action Livewire ----------

test('khách hàng không gọi được action đổi trạng thái qua Livewire', function () {
    $order = adminTestOrder();

    Livewire::actingAs(User::factory()->create())
        ->test(OrdersIndex::class)
        ->assertForbidden();

    expect($order->fresh()->status)->toBe(Order::STATUS_PENDING);
});
