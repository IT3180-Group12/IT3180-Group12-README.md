<?php

use App\Models\User;
use Database\Seeders\UserSeeder;

test('visitor vào /admin bị chuyển về trang đăng nhập', function () {
    $this->get('/admin')->assertRedirect(route('login'));
});

test('customer vào /admin bị chặn 403', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertForbidden();
});

test('admin vào được /admin', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin')
        ->assertOk();
});

test('đăng ký kèm role=admin vẫn chỉ là customer', function () {
    $this->post(route('register.store'), [
        'name' => 'Hacker',
        'email' => 'hacker@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'admin',
    ]);

    expect(User::where('email', 'hacker@example.com')->first()->role)->toBe('customer');
});

test('đăng xuất xong thì không vào /admin được nữa', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('logout'));

    $this->get('/admin')->assertRedirect(route('login'));
});

test('chạy lại seeder không ghi đè tài khoản admin đã có', function () {
    $this->seed(UserSeeder::class);

    $admin = User::where('email', 'admin@bookstore.vn')->first();
    $admin->password = 'MatKhauMoi@123';
    $admin->save();

    $this->seed(UserSeeder::class);

    $admin->refresh();
    expect(Hash::check('MatKhauMoi@123', $admin->password))->toBeTrue()
        ->and($admin->role)->toBe('admin');
});
