<?php

use App\Livewire\Admin\Customers\Index;
use App\Models\Order;
use App\Models\User;
use Livewire\Livewire;

function createCustomerOrder(User $customer, int $total, string $status, string $code): Order
{
    return Order::query()->create([
        'code' => $code,
        'user_id' => $customer->id,
        'recipient_name' => $customer->name,
        'phone' => '0912345678',
        'shipping_address' => '1 Dai Co Viet, Ha Noi',
        'subtotal' => $total,
        'shipping_fee' => 0,
        'total' => $total,
        'payment_method' => Order::PAYMENT_COD,
        'payment_status' => $status === Order::STATUS_COMPLETED
            ? Order::PAYMENT_STATUS_PAID
            : Order::PAYMENT_STATUS_UNPAID,
        'status' => $status,
    ]);
}

it('blocks guests and non-admin users from customer management', function () {
    $this->get('/admin/customers')->assertRedirect(route('login'));

    $customer = User::factory()->create(['role' => 'customer']);

    $this->actingAs($customer)
        ->get('/admin/customers')
        ->assertForbidden();
});

it('shows customer list in read-only mode without leaking password hashes', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->create([
        'name' => 'Nguyen Van A',
        'email' => 'a@example.com',
        'phone' => '0912345678',
        'role' => 'customer',
    ]);

    createCustomerOrder($customer, 250000, Order::STATUS_COMPLETED, 'BS2612190001');
    createCustomerOrder($customer, 100000, Order::STATUS_CANCELLED, 'BS2612190002');

    $this->actingAs($admin)
        ->get('/admin/customers')
        ->assertSuccessful()
        ->assertSee('Khách hàng')
        ->assertSee('Nguyen Van A')
        ->assertSee('0912345678')
        ->assertSee('250.000 đ')
        ->assertDontSee($customer->password);
});

it('filters customers by search and order status', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $buyer = User::factory()->create(['name' => 'Buyer One', 'role' => 'customer']);
    $idle = User::factory()->create(['name' => 'Idle Two', 'role' => 'customer']);

    createCustomerOrder($buyer, 120000, Order::STATUS_COMPLETED, 'BS2612190003');

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->set('filter', 'ordered')
        ->assertSee('Buyer One')
        ->assertDontSee('Idle Two')
        ->set('filter', 'none')
        ->assertSee('Idle Two')
        ->assertDontSee('Buyer One')
        ->set('filter', 'all')
        ->set('search', 'Buyer One')
        ->assertSee('Buyer One')
        ->assertDontSee('Idle Two');
});

it('blocks non-admin users from invoking the Livewire customer component directly', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->create(['role' => 'customer']);
    $target = User::factory()->create(['role' => 'customer']);

    Livewire::actingAs($customer)
        ->test(Index::class)
        ->assertForbidden();

    $component = Livewire::actingAs($admin)->test(Index::class);

    $this->actingAs($customer);

    $component->call('openCustomer', $target->id)
        ->assertForbidden();
});

it('translates the page title and opens and closes the customer detail modal safely', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->create([
        'name' => 'Tran Thi B',
        'email' => 'b@example.com',
        'phone' => '0987654321',
        'role' => 'customer',
        'remember_token' => 'secret-remember-token-xyz',
    ]);

    createCustomerOrder($customer, 180000, Order::STATUS_COMPLETED, 'BS2612190010');

    $this->actingAs($admin)
        ->get('/admin/customers')
        ->assertSuccessful()
        ->assertSee('<title>', false)
        ->assertSee('Quản lý khách hàng');

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->call('openCustomer', $admin->id)
        ->assertSet('selectedCustomerId', null)
        ->call('openCustomer', $customer->id)
        ->assertSet('selectedCustomerId', $customer->id)
        ->assertSee('BS2612190010')
        ->assertSee('Ngày đặt')
        ->assertDontSee('Date')
        ->assertDontSee($customer->password)
        ->assertDontSee('secret-remember-token-xyz')
        ->call('closeCustomer')
        ->assertSet('selectedCustomerId', null);
});

it('counts new customers this month using Asia/Ho_Chi_Minh timezone boundaries', function () {
    $this->travelTo(now()->setDate(2026, 12, 15)->setTime(10, 0, 0));

    $admin = User::factory()->create(['role' => 'admin']);

    // 23:30 ngày 30/11 giờ VN (vẫn thuộc tháng 11, KHÔNG được tính sang tháng 12)
    User::factory()->create([
        'role' => 'customer',
        'created_at' => now()->setDate(2026, 11, 30)->setTime(23, 30, 0),
    ]);

    // 23:30 ngày 31/12 giờ VN (vẫn thuộc tháng 12, PHẢI được tính vào tháng 12)
    User::factory()->create([
        'role' => 'customer',
        'created_at' => now()->setDate(2026, 12, 31)->setTime(23, 30, 0),
    ]);

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->assertViewHas('stats', fn (array $stats): bool => $stats['total'] === 2 && $stats['new_this_month'] === 1);
});
