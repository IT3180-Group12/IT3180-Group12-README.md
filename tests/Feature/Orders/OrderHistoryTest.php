<?php

use App\Livewire\Orders\Index;
use App\Models\Order;
use App\Models\User;
use Livewire\Livewire;

/**
 * Tạo nhanh một đơn hàng với mã cho trước để kiểm thử danh sách.
 */
function makeHistoryOrder(User $user, string $code, array $overrides = []): Order
{
    $subtotal = $overrides['subtotal'] ?? 100000;

    return Order::query()->create([
        'user_id' => $user->id,
        'code' => $code,
        'recipient_name' => $overrides['recipient_name'] ?? $user->name,
        'phone' => '0912345678',
        'shipping_address' => 'Số 1 Đại Cồ Việt, Hà Nội',
        'subtotal' => $subtotal,
        'shipping_fee' => 30000,
        'total' => $subtotal + 30000,
        'payment_method' => $overrides['payment_method'] ?? Order::PAYMENT_COD,
        'payment_status' => 'unpaid',
        'status' => $overrides['status'] ?? Order::STATUS_PENDING,
    ]);
}

test('guest is redirected to login from order history', function () {
    $this->get(route('orders.index'))->assertRedirect(route('login'));
});

test('order history lists only the authenticated user orders', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();

    makeHistoryOrder($me, 'BS0000000001');
    makeHistoryOrder($other, 'BS0000000002');

    $this->actingAs($me);

    Livewire::test(Index::class)
        ->assertSee('BS0000000001')
        ->assertDontSee('BS0000000002');
});

test('status tab filters orders and stays scoped to the user', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();

    makeHistoryOrder($me, 'BS0000000010', ['status' => Order::STATUS_PENDING]);
    makeHistoryOrder($me, 'BS0000000011', ['status' => Order::STATUS_COMPLETED]);
    makeHistoryOrder($other, 'BS0000000012', ['status' => Order::STATUS_PENDING]);

    $this->actingAs($me);

    Livewire::test(Index::class)
        ->set('status', Order::STATUS_PENDING)
        ->assertSee('BS0000000010')
        ->assertDontSee('BS0000000011')
        ->assertDontSee('BS0000000012');
});

test('search by order code stays scoped to the user', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();

    makeHistoryOrder($me, 'BS9000000001');
    makeHistoryOrder($me, 'BS8000000001');
    makeHistoryOrder($other, 'BS9000000002');

    $this->actingAs($me);

    Livewire::test(Index::class)
        ->set('search', 'BS9')
        ->assertSee('BS9000000001')
        ->assertDontSee('BS8000000001')
        ->assertDontSee('BS9000000002');
});

test('order history paginates ten per page with items eager loaded', function () {
    $me = User::factory()->create();

    for ($i = 1; $i <= 11; $i++) {
        makeHistoryOrder($me, 'BSP'.str_pad((string) $i, 9, '0', STR_PAD_LEFT));
    }

    $this->actingAs($me);

    $component = Livewire::test(Index::class);
    $orders = $component->viewData('orders');

    expect($orders->count())->toBe(10)
        ->and($orders->total())->toBe(11)
        ->and($orders->getCollection()->every(fn (Order $order): bool => $order->relationLoaded('items')))->toBeTrue();

    $component->call('gotoPage', 2);

    expect($component->viewData('orders')->count())->toBe(1);
});
