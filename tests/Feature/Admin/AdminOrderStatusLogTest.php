<?php

use App\Livewire\Admin\Orders\Show as OrdersShow;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\User;
use App\Services\OrderService;
use App\Services\OrderStatusService;
use Livewire\Livewire;

/**
 * Tạo 1 đơn (kèm 1 dòng sách nếu truyền $cover) cho test QT-01.
 *
 * @param  array<string, mixed>  $overrides
 */
function qt01TestOrder(array $overrides = [], ?BookCover $cover = null, int $quantity = 1): Order
{
    static $sequence = 0;
    $sequence++;

    $order = Order::query()->create(array_merge([
        'code' => 'BS261217'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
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

function qt01TestCover(int $stock = 8, int $price = 120000): BookCover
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

// ---------- Nhật ký trạng thái (order_status_logs) ----------

test('admin đổi trạng thái thì ghi 1 dòng log đúng from/to/changed_by', function () {
    $order = qt01TestOrder();

    app(OrderStatusService::class)->transition($order, Order::STATUS_CONFIRMED, $this->admin->id);

    $logs = $order->statusLogs()->get();

    expect($logs)->toHaveCount(1)
        ->and($logs->first()->from_status)->toBe(Order::STATUS_PENDING)
        ->and($logs->first()->to_status)->toBe(Order::STATUS_CONFIRMED)
        ->and($logs->first()->changed_by)->toBe($this->admin->id);
});

test('khách hủy đơn pending thì có log cancelled và tồn kho được hoàn', function () {
    $cover = qt01TestCover(stock: 8);
    $order = qt01TestOrder(cover: $cover, quantity: 2);
    $customer = $order->user;

    app(OrderService::class)->cancelByCustomer($customer, $order);

    expect($order->fresh()->status)->toBe(Order::STATUS_CANCELLED)
        ->and($cover->fresh()->stock)->toBe(10);

    $this->assertDatabaseHas(OrderStatusLog::class, [
        'order_id' => $order->id,
        'from_status' => Order::STATUS_PENDING,
        'to_status' => Order::STATUS_CANCELLED,
        'changed_by' => $customer->id,
        'note' => 'Cancelled by customer',
    ]);
});

// ---------- Nút xác nhận đã nhận chuyển khoản ----------

test('admin xác nhận chuyển khoản đơn QR: đánh dấu đã thanh toán, có log, status không đổi', function () {
    $order = qt01TestOrder(['payment_method' => Order::PAYMENT_BANK_QR]);

    Livewire::actingAs($this->admin)
        ->test(OrdersShow::class, ['order' => $order])
        ->call('confirmBankTransfer')
        ->assertSet('feedbackType', 'success');

    $fresh = $order->fresh();

    expect($fresh->payment_status)->toBe(Order::PAYMENT_STATUS_PAID)
        ->and($fresh->paid_at)->not->toBeNull()
        ->and($fresh->status)->toBe(Order::STATUS_PENDING);

    $this->assertDatabaseHas(OrderStatusLog::class, [
        'order_id' => $order->id,
        'from_status' => Order::STATUS_PENDING,
        'to_status' => Order::STATUS_PENDING,
        'changed_by' => $this->admin->id,
        'note' => 'Bank transfer confirmed by admin',
    ]);
});

test('xác nhận chuyển khoản lần 2 không tạo log trùng (idempotent)', function () {
    $order = qt01TestOrder(['payment_method' => Order::PAYMENT_BANK_QR]);

    app(OrderStatusService::class)->confirmBankTransfer($order, $this->admin->id);
    app(OrderStatusService::class)->confirmBankTransfer($order, $this->admin->id);

    $logs = OrderStatusLog::query()
        ->where('order_id', $order->id)
        ->where('note', 'Bank transfer confirmed by admin')
        ->get();

    expect($logs)->toHaveCount(1)
        ->and($order->fresh()->payment_status)->toBe(Order::PAYMENT_STATUS_PAID);
});

test('đơn COD hoặc đơn đã hủy thì không xác nhận chuyển khoản, không ghi log', function (array $overrides) {
    $order = qt01TestOrder($overrides);

    app(OrderStatusService::class)->confirmBankTransfer($order, $this->admin->id);

    expect($order->fresh()->payment_status)->toBe(Order::PAYMENT_STATUS_UNPAID)
        ->and($order->fresh()->paid_at)->toBeNull()
        ->and(OrderStatusLog::query()->where('order_id', $order->id)->count())->toBe(0);
})->with([
    'đơn COD' => [['payment_method' => Order::PAYMENT_COD]],
    'đơn QR đã hủy' => [['payment_method' => Order::PAYMENT_BANK_QR, 'status' => Order::STATUS_CANCELLED]],
]);

test('khách thường không gọi được action xác nhận chuyển khoản', function () {
    $order = qt01TestOrder(['payment_method' => Order::PAYMENT_BANK_QR]);
    $customer = $order->user;

    Livewire::actingAs($customer)
        ->test(OrdersShow::class, ['order' => $order])
        ->assertForbidden();

    $component = Livewire::actingAs($this->admin)
        ->test(OrdersShow::class, ['order' => $order]);

    $this->actingAs($customer);

    $component->call('confirmBankTransfer')
        ->assertForbidden();

    expect($order->fresh()->payment_status)->toBe(Order::PAYMENT_STATUS_UNPAID);
});

test('gọi confirmBankTransfer qua Livewire khi đơn đã hủy hoặc COD sẽ báo lỗi thay vì báo thành công giả', function (array $overrides) {
    $order = qt01TestOrder($overrides);

    Livewire::actingAs($this->admin)
        ->test(OrdersShow::class, ['order' => $order])
        ->call('confirmBankTransfer')
        ->assertSet('feedbackType', 'error')
        ->assertSee(__('Unable to confirm bank transfer for this order.'));

    expect($order->fresh()->payment_status)->toBe(Order::PAYMENT_STATUS_UNPAID)
        ->and($order->fresh()->paid_at)->toBeNull();
})->with([
    'đơn COD' => [['payment_method' => Order::PAYMENT_COD]],
    'đơn QR đã hủy' => [['payment_method' => Order::PAYMENT_BANK_QR, 'status' => Order::STATUS_CANCELLED]],
]);

test('đơn chuyển sang completed thì set paid_at khi tự đánh dấu đã thanh toán', function () {
    $order = qt01TestOrder(['status' => Order::STATUS_SHIPPING]);

    app(OrderStatusService::class)->transition($order, Order::STATUS_COMPLETED, $this->admin->id);

    expect($order->fresh())
        ->status->toBe(Order::STATUS_COMPLETED)
        ->payment_status->toBe(Order::PAYMENT_STATUS_PAID)
        ->paid_at->not->toBeNull();
});
