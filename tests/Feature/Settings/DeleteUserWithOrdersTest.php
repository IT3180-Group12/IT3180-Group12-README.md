<?php

use App\Models\Order;
use App\Models\User;
use Livewire\Livewire;

/**
 * Tạo một đơn hàng tối thiểu cho người dùng để mô phỏng tài khoản đã có lịch sử mua hàng.
 */
function createOrderForUser(User $user): Order
{
    return Order::query()->create([
        'user_id' => $user->id,
        'recipient_name' => $user->name,
        'phone' => '0912345678',
        'shipping_address' => 'Số 1 Đại Cồ Việt, Hà Nội',
        'subtotal' => 100000,
        'shipping_fee' => 0,
        'total' => 100000,
        'payment_method' => Order::PAYMENT_COD,
        'payment_status' => 'unpaid',
        'status' => Order::STATUS_PENDING,
    ]);
}

test('user with an order cannot delete the account', function () {
    $user = User::factory()->create();
    createOrderForUser($user);

    $this->actingAs($user);

    Livewire::test('settings.delete-user-form')
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertHasErrors(['accountDeletion'])
        ->assertNoRedirect();

    expect($user->fresh())->not->toBeNull();
    expect(auth()->check())->toBeTrue();
});

test('user without orders can delete the account and is logged out', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('settings.delete-user-form')
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('wrong password prevents account deletion', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('settings.delete-user-form')
        ->set('password', 'wrong-password')
        ->call('deleteUser')
        ->assertHasErrors(['password']);

    expect($user->fresh())->not->toBeNull();
    expect(auth()->check())->toBeTrue();
});
