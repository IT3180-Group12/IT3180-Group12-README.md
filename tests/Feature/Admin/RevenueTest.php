<?php

use App\Livewire\Admin\Revenue;
use App\Models\Order;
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
    unset($attributes['created_at']);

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

    if ($createdAt !== null) {
        $order->timestamps = false;
        $order->created_at = $createdAt;
        $order->updated_at = $createdAt;
    }

    $order->save();

    return $order;
}

it('blocks non-admin users from accessing revenue page', function () {
    $customer = User::factory()->create();

    $this->actingAs($customer)
        ->get(route('admin.revenue.index'))
        ->assertForbidden();
});

it('calculates completed revenue excluding shipping fees in daily mode', function () {
    $admin = makeAdminUser();
    $customer = User::factory()->create();

    $older = makeOrder($customer->id, [
        'subtotal' => 200000,
        'shipping_fee' => 25000,
        'total' => 225000,
        'created_at' => now('Asia/Ho_Chi_Minh')->subDays(2)->utc(),
    ]);
    $newer = makeOrder($customer->id, [
        'subtotal' => 500000,
        'shipping_fee' => 30000,
        'total' => 530000,
        'created_at' => now('Asia/Ho_Chi_Minh')->subDay()->utc(),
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
        ->assertSee($newer->created_at->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y'))
        ->assertSee($older->created_at->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y'));
});

it('filters by a specific day in daily mode', function () {
    $admin = makeAdminUser();
    $customer = User::factory()->create();

    $targetDay = now('Asia/Ho_Chi_Minh')->subDays(3)->toDateString();

    makeOrder($customer->id, [
        'subtotal' => 150000,
        'created_at' => now('Asia/Ho_Chi_Minh')->subDays(3)->setTime(10, 0)->utc(),
    ]);
    makeOrder($customer->id, [
        'subtotal' => 400000,
        'created_at' => now('Asia/Ho_Chi_Minh')->subDay()->setTime(10, 0)->utc(),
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
        'created_at' => CarbonImmutable::createFromFormat('Y-m-d H:i', '2026-11-01 09:00', 'Asia/Ho_Chi_Minh')->utc(),
    ]);
    makeOrder($customer->id, [
        'subtotal' => 280000,
        'created_at' => CarbonImmutable::createFromFormat('Y-m-d H:i', '2026-11-20 15:00', 'Asia/Ho_Chi_Minh')->utc(),
    ]);

    $this->actingAs($admin);

    Livewire::test(Revenue::class)
        ->call('setMode', 'month')
        ->set('selectedMonth', $month)
        ->assertSet('sortDir', 'asc')
        ->assertViewHas('periodRevenue', 400000)
        ->assertViewHas('periodOrders', 2)
        ->assertViewHas('dailyRows', fn ($rows) => $rows->count() === 30 && $rows->first()['date'] === '2026-11-01');
});

it('supports monthly summary and custom date range', function () {
    $admin = makeAdminUser();
    $customer = User::factory()->create();

    makeOrder($customer->id, [
        'subtotal' => 300000,
        'created_at' => CarbonImmutable::createFromFormat('Y-m-d H:i', '2026-10-10 12:00', 'Asia/Ho_Chi_Minh')->utc(),
    ]);
    makeOrder($customer->id, [
        'subtotal' => 600000,
        'created_at' => CarbonImmutable::createFromFormat('Y-m-d H:i', '2026-12-05 12:00', 'Asia/Ho_Chi_Minh')->utc(),
    ]);

    $this->actingAs($admin);

    Livewire::test(Revenue::class)
        ->call('setMode', 'monthly')
        ->assertViewHas('periodRevenue', 900000)
        ->call('setMode', 'range')
        ->set('fromDate', '2026-10-01')
        ->set('toDate', '2026-10-31')
        ->assertViewHas('periodRevenue', 300000)
        ->assertViewHas('periodOrders', 1);
});
