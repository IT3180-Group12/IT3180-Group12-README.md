<?php

use App\Livewire\Admin\Revenue;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function makeAdminUser(): User
{
    return User::factory()->create([
        'role' => 'admin',
    ]);
}

function makeOrder(int $userId, array $attributes = []): Order
{
    $createdAt = $attributes['created_at'] ?? null;
    $updatedAt = $attributes['updated_at'] ?? null;
    unset($attributes['created_at'], $attributes['updated_at']);

    $order = new Order(array_merge([
        'user_id' => $userId,
        'recipient_name' => 'Test Buyer',
        'phone' => '0912345678',
        'shipping_address' => '1 Dai Co Viet, Ha Noi',
        'subtotal' => 100000,
        'shipping_fee' => 30000,
        'total' => 130000,
        'payment_method' => Order::PAYMENT_COD,
        'payment_status' => Order::PAYMENT_STATUS_PAID,
        'status' => Order::STATUS_COMPLETED,
    ], $attributes));

    if ($createdAt !== null || $updatedAt !== null) {
        $order->timestamps = false;
        $order->created_at = $createdAt ?? $updatedAt;
        $order->updated_at = $updatedAt ?? $createdAt;
    }

    $order->save();

    return $order;
}

function makeRevenueBookCover(string $title, int $price = 100000): BookCover
{
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create([
        'category_id' => $category->id,
        'title' => $title,
        'price' => $price,
        'stock' => 20,
        'cover_type' => 'paperback',
    ]);

    return $book->covers()->firstOrFail();
}

it('blocks non-admin users from accessing revenue page', function () {
    $customer = User::factory()->create();

    $this->actingAs($customer)
        ->get(route('admin.revenue.index'))
        ->assertForbidden();
});

it('blocks non-admin users from mounting or calling revenue Livewire component', function () {
    $customer = User::factory()->create();

    Livewire::actingAs($customer)
        ->test(Revenue::class)
        ->assertForbidden();
});

it('calculates completed revenue excluding shipping fees in daily mode', function () {
    $admin = makeAdminUser();
    $customer = User::factory()->create();

    $older = makeOrder($customer->id, [
        'subtotal' => 200000,
        'shipping_fee' => 25000,
        'total' => 225000,
        'created_at' => now('Asia/Ho_Chi_Minh')->subDays(2),
    ]);
    $newer = makeOrder($customer->id, [
        'subtotal' => 500000,
        'shipping_fee' => 30000,
        'total' => 530000,
        'created_at' => now('Asia/Ho_Chi_Minh')->subDay(),
    ]);
    makeOrder($customer->id, [
        'subtotal' => 999000,
        'status' => Order::STATUS_CANCELLED,
    ]);

    $this->actingAs($admin);

    Livewire::test(Revenue::class)
        ->assertSet('mode', 'daily')
        ->assertViewHas('periodRevenue', 700000)
        ->assertViewHas('periodOrders', 2)
        ->assertSee($newer->updated_at->format('d/m/Y'))
        ->assertSee($older->updated_at->format('d/m/Y'));
});

it('counts revenue by completion date in Vietnam time including late-evening orders', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-10 12:00:00', 'Asia/Ho_Chi_Minh'));
    $admin = makeAdminUser();
    $customer = User::factory()->create();

    makeOrder($customer->id, [
        'subtotal' => 350000,
        'created_at' => CarbonImmutable::createFromFormat('Y-m-d H:i:s', '2026-11-01 10:00:00', 'Asia/Ho_Chi_Minh'),
        'updated_at' => CarbonImmutable::createFromFormat('Y-m-d H:i:s', '2026-11-05 22:30:00', 'Asia/Ho_Chi_Minh'),
    ]);

    $this->actingAs($admin);

    Livewire::test(Revenue::class)
        ->assertSee('05/11/2026')
        ->assertDontSee('06/11/2026')
        ->assertDontSee('01/11/2026')
        ->set('selectedDate', '2026-11-05')
        ->assertViewHas('periodRevenue', 350000)
        ->assertViewHas('periodOrders', 1)
        ->set('selectedDate', '2026-11-01')
        ->assertViewHas('periodRevenue', 0)
        ->assertViewHas('periodOrders', 0);
});

it('filters by a specific day in daily mode', function () {
    $admin = makeAdminUser();
    $customer = User::factory()->create();

    $targetDay = now('Asia/Ho_Chi_Minh')->subDays(3)->toDateString();

    makeOrder($customer->id, [
        'subtotal' => 150000,
        'created_at' => now('Asia/Ho_Chi_Minh')->subDays(3)->setTime(10, 0),
    ]);
    makeOrder($customer->id, [
        'subtotal' => 400000,
        'created_at' => now('Asia/Ho_Chi_Minh')->subDay()->setTime(10, 0),
    ]);

    $this->actingAs($admin);

    Livewire::test(Revenue::class)
        ->set('selectedDate', $targetDay)
        ->assertViewHas('periodRevenue', 150000)
        ->assertViewHas('periodOrders', 1);
});

it('renders monthly breakdown from day 1 to end of month', function () {
    $admin = makeAdminUser();
    $customer = User::factory()->create();
    $month = '2026-11';

    makeOrder($customer->id, [
        'subtotal' => 120000,
        'created_at' => CarbonImmutable::createFromFormat('Y-m-d H:i', '2026-11-01 09:00', 'Asia/Ho_Chi_Minh'),
    ]);
    makeOrder($customer->id, [
        'subtotal' => 280000,
        'created_at' => CarbonImmutable::createFromFormat('Y-m-d H:i', '2026-11-20 15:00', 'Asia/Ho_Chi_Minh'),
    ]);
    // Đơn hoàn thành lúc 23:15 ngày cuối tháng vẫn phải nằm trong tháng 11, không nhảy sang tháng 12
    makeOrder($customer->id, [
        'subtotal' => 100000,
        'created_at' => CarbonImmutable::createFromFormat('Y-m-d H:i', '2026-11-30 23:15', 'Asia/Ho_Chi_Minh'),
    ]);

    $this->actingAs($admin);

    Livewire::test(Revenue::class)
        ->call('setMode', 'month')
        ->set('selectedMonth', $month)
        ->assertSet('sortDir', 'asc')
        ->assertViewHas('periodRevenue', 500000)
        ->assertViewHas('periodOrders', 3)
        ->assertViewHas('dailyRows', fn ($rows) => $rows->count() === 30 && $rows->first()['date'] === '2026-11-01' && $rows->last()['revenue'] === 100000);
});

it('supports monthly summary, viewMonth, invalid inputs and reversed custom date range', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-27 12:00:00', 'Asia/Ho_Chi_Minh'));
    $admin = makeAdminUser();
    $customer = User::factory()->create();

    makeOrder($customer->id, [
        'subtotal' => 300000,
        'created_at' => CarbonImmutable::createFromFormat('Y-m-d H:i', '2026-10-10 12:00', 'Asia/Ho_Chi_Minh'),
    ]);
    makeOrder($customer->id, [
        'subtotal' => 600000,
        'created_at' => CarbonImmutable::createFromFormat('Y-m-d H:i', '2026-12-05 12:00', 'Asia/Ho_Chi_Minh'),
    ]);

    $this->actingAs($admin);

    Livewire::test(Revenue::class)
        ->call('setMode', 'monthly')
        ->assertViewHas('periodRevenue', 900000)
        ->call('viewMonth', '2026-10')
        ->assertSet('mode', 'month')
        ->assertSet('selectedMonth', '2026-10')
        ->assertSet('sortDir', 'asc')
        ->assertViewHas('periodRevenue', 300000)
        ->call('setMode', 'daily')
        ->set('selectedDate', 'not-a-date')
        ->assertSet('selectedDate', '')
        ->call('setMode', 'range')
        ->set('fromDate', '2026-10-31')
        ->set('toDate', '2026-10-01')
        ->assertViewHas('periodRevenue', 300000)
        ->assertViewHas('periodOrders', 1);
});

it('ranks top selling books across non-cancelled orders and merges renamed snapshots', function () {
    $admin = makeAdminUser();
    $customer = User::factory()->create();

    $coverA = makeRevenueBookCover('Tên Sách Mới', 100000);
    $coverB = makeRevenueBookCover('Sách Thứ Hai', 150000);
    $coverCancelled = makeRevenueBookCover('Sách Bị Hủy', 200000);

    $completed = makeOrder($customer->id, [
        'subtotal' => 200000,
        'status' => Order::STATUS_COMPLETED,
    ]);
    $pending = makeOrder($customer->id, [
        'subtotal' => 300000,
        'status' => Order::STATUS_PENDING,
    ]);
    $shipping = makeOrder($customer->id, [
        'subtotal' => 300000,
        'status' => Order::STATUS_SHIPPING,
    ]);
    $cancelled = makeOrder($customer->id, [
        'subtotal' => 800000,
        'status' => Order::STATUS_CANCELLED,
    ]);

    // Cùng book_id nhưng snapshot book_title khác nhau vẫn phải gom thành 1 dòng
    OrderItem::query()->create([
        'order_id' => $completed->id,
        'book_id' => $coverA->book_id,
        'book_cover_id' => $coverA->id,
        'book_title' => 'Tên Sách Cũ',
        'cover_type' => $coverA->cover_type,
        'unit_price' => 100000,
        'quantity' => 2,
    ]);
    OrderItem::query()->create([
        'order_id' => $pending->id,
        'book_id' => $coverA->book_id,
        'book_cover_id' => $coverA->id,
        'book_title' => 'Tên Sách Mới',
        'cover_type' => $coverA->cover_type,
        'unit_price' => 100000,
        'quantity' => 3,
    ]);
    OrderItem::query()->create([
        'order_id' => $shipping->id,
        'book_id' => $coverB->book_id,
        'book_cover_id' => $coverB->id,
        'book_title' => 'Sách Thứ Hai',
        'cover_type' => $coverB->cover_type,
        'unit_price' => 150000,
        'quantity' => 2,
    ]);
    OrderItem::query()->create([
        'order_id' => $cancelled->id,
        'book_id' => $coverCancelled->book_id,
        'book_cover_id' => $coverCancelled->id,
        'book_title' => 'Sách Bị Hủy',
        'cover_type' => $coverCancelled->cover_type,
        'unit_price' => 200000,
        'quantity' => 4,
    ]);

    $this->actingAs($admin);

    Livewire::test(Revenue::class)
        ->assertViewHas('topBooks', function ($topBooks) {
            return $topBooks->count() === 2
                && $topBooks[0]['title'] === 'Tên Sách Mới'
                && $topBooks[0]['qty'] === 5
                && $topBooks[0]['revenue'] === 500000
                && $topBooks[1]['title'] === 'Sách Thứ Hai'
                && $topBooks[1]['qty'] === 2
                && $topBooks[1]['revenue'] === 300000;
        });
});

it('DR12 QT-03 giới hạn kỳ mặc định và vẫn cho xem ngày cũ', function (string $mode, string $first, string $outside) {
    $this->travelTo(CarbonImmutable::parse('2026-12-27 12:00:00', 'Asia/Ho_Chi_Minh'));
    $this->actingAs(makeAdminUser());
    $buyer = User::factory()->create();
    foreach ([$first, $outside] as $day) {
        makeOrder($buyer->id, ['created_at' => $day.' 12:00:00']);
    }
    Livewire::test(Revenue::class)->call('setMode', $mode)
        ->assertViewHas('periodRevenue', 100000)
        ->assertViewHas('periodOrders', 1)
        ->set('selectedDate', $outside)
        ->assertViewHas('periodRevenue', 100000);
})->with([
    '30 days' => ['daily', '2026-11-28', '2026-11-27'],
    '12 months' => ['monthly', '2026-01-01', '2025-12-31'],
]);

it('DR12 QT-03 chọn tháng hai vào ngày 31', function () {
    $this->travelTo(CarbonImmutable::parse('2026-03-31 12:00:00', 'Asia/Ho_Chi_Minh'));
    $this->actingAs(makeAdminUser());
    makeOrder(User::factory()->create()->id, ['created_at' => '2026-02-10 12:00:00']);
    Livewire::test(Revenue::class)->call('viewMonth', '2026-02')
        ->assertSet('selectedMonth', '2026-02')
        ->assertViewHas('periodRevenue', 100000);
});
