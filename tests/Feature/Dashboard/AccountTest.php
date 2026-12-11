<?php

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('đổi mật khẩu thành công', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->put(route('dashboard.password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors();

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
});

test('sai mật khẩu hiện tại thì không đổi mật khẩu', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->put(route('dashboard.password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasErrors('current_password');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('xác nhận mật khẩu không khớp bị từ chối', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->put(route('dashboard.password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'different-password',
        ])
        ->assertSessionHasErrors('password');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('xóa tài khoản không có đơn thì xóa user và đăng xuất', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->delete(route('dashboard.account.destroy'), ['password' => 'password'])
        ->assertRedirect('/');

    expect(User::query()->whereKey($user->id)->exists())->toBeFalse()
        ->and(auth()->check())->toBeFalse();
});

test('tài khoản có đơn completed không xóa được nhưng không lỗi 500', function () {
    $user = User::factory()->create();
    dashboardOrderFor($user, ['status' => Order::STATUS_COMPLETED]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->delete(route('dashboard.account.destroy'), ['password' => 'password'])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrorsIn('accountDeletion', ['password']);

    expect($user->fresh())->not->toBeNull()
        ->and(auth()->check())->toBeTrue();
});

test('tài khoản có đơn pending không xóa được nhưng không lỗi 500', function () {
    $user = User::factory()->create();
    dashboardOrderFor($user, ['status' => Order::STATUS_PENDING]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->delete(route('dashboard.account.destroy'), ['password' => 'password'])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrorsIn('accountDeletion', ['password']);

    expect($user->fresh())->not->toBeNull()
        ->and(auth()->check())->toBeTrue();
});

test('sai mật khẩu thì tài khoản không bị xóa', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->delete(route('dashboard.account.destroy'), ['password' => 'wrong-password'])
        ->assertSessionHasErrorsIn('accountDeletion', ['password']);

    expect($user->fresh())->not->toBeNull()
        ->and(auth()->check())->toBeTrue();
});
