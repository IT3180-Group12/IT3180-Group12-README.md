<?php

use App\Models\Order;
use App\Models\User;

test('chọn tiếng Anh thì dashboard hiển thị tiếng Anh', function () {
    $user = User::factory()->create();

    $this->from(route('dashboard'))
        ->get('/language/en')
        ->assertSessionHas('locale', 'en');

    $this->actingAs($user)
        ->withSession(['locale' => 'en'])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('My account')
        ->assertSee('Profile')
        ->assertSee('Address book');
});

test('mặc định dashboard hiển thị tiếng Việt', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Tài khoản của tôi')
        ->assertSee('Hồ sơ')
        ->assertSee('Sổ địa chỉ');
});

test('locale được giữ khi mở chi tiết đơn', function () {
    $user = User::factory()->create();
    $order = dashboardOrderFor($user);

    $this->actingAs($user)
        ->withSession(['locale' => 'en'])
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee('Order details #')
        ->assertSee('Order summary');
});

test('locale tiếng Anh được giữ sau khi đăng nhập', function () {
    $user = User::factory()->create();

    $this->withSession(['locale' => 'en'])
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('My account');
});

test('đơn của khách khác không xuất hiện trên dashboard', function () {
    $order = dashboardOrderFor(User::factory()->create(), ['status' => Order::STATUS_CANCELLED]);

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee($order->code);
});
