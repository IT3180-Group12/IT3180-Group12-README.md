<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('admin truy cập /dashboard được vào trang tài khoản, không bị chuyển hướng', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $response = $this->get(route('dashboard'));

    $response->assertOk();
    $response->assertViewIs('dashboard');
});

test('khách hàng vẫn vào được dashboard, không bị chuyển hướng', function () {
    $customer = User::factory()->create();
    $this->actingAs($customer);

    $response = $this->get(route('dashboard'));

    $response->assertOk();
    $response->assertViewIs('dashboard');
});
