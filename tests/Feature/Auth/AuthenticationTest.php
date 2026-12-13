<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('khách hàng đang dở trang thanh toán thì đăng nhập xong quay lại đúng trang đó', function () {
    $user = User::factory()->create();

    $this->withSession(['url.intended' => route('checkout.index')])
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])
        ->assertRedirect(route('checkout.index'));
});

test('admin đăng nhập xong vào thẳng trang quản trị', function () {
    $admin = User::factory()->admin()->create();

    $this->post(route('login.store'), [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin);
});

test('admin đang dở một trang quản trị thì đăng nhập xong quay lại trang đó', function () {
    $admin = User::factory()->admin()->create();

    $this->withSession(['url.intended' => route('admin.orders.index')])
        ->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])
        ->assertRedirect(route('admin.orders.index'));
});

test('admin bị đưa về trang quản trị dù url.intended là trang khách hàng', function () {
    $admin = User::factory()->admin()->create();

    $this->withSession(['url.intended' => route('checkout.index')])
        ->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])
        ->assertRedirect(route('admin.dashboard'));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrorsIn('email');

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('users cannot authenticate with an unregistered email', function () {
    $response = $this->post(route('login.store'), [
        'email' => 'unknown@example.com',
        'password' => 'BookStore123!',
    ]);

    $response->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('BR-13: sai 5 lần thì khóa 5 phút và báo lỗi trên form', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 5; $i++) {
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'sai-mat-khau']);
    }

    // Lần 6 dù đúng mật khẩu vẫn bị chặn, quay về form kèm lỗi ở ô email
    $this->from(route('login'))
        ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    // Hết 5 phút thì đăng nhập lại được
    $this->travel(5)->minutes();
    $this->travel(1)->seconds();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->assertAuthenticated();
});
