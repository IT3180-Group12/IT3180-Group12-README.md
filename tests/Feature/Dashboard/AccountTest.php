<?php

use App\Actions\LogoutOtherSessions;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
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

test('đổi mật khẩu thành công thì xóa các phiên khác của user và xoay remember_token', function () {
    config(['session.driver' => 'database']);
    $user = User::factory()->create();
    $oldRememberToken = $user->remember_token;

    DB::table('sessions')->insert([
        'id' => 'phien-tren-may-khac',
        'user_id' => $user->id,
        'ip_address' => '10.0.0.2',
        'user_agent' => 'May khac',
        'payload' => '',
        'last_activity' => time(),
    ]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->put(route('dashboard.password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('sessions', ['id' => 'phien-tren-may-khac']);

    $freshUser = $user->fresh();
    expect(Hash::check('new-password', $freshUser->password))->toBeTrue()
        ->and($freshUser->remember_token)->not->toBe($oldRememberToken)
        ->and($freshUser->remember_token)->not->toBeNull();
});

test('sai mật khẩu hiện tại thì không xóa phiên khác và không đổi remember_token', function () {
    config(['session.driver' => 'database']);
    $user = User::factory()->create();
    $oldRememberToken = $user->remember_token;

    DB::table('sessions')->insert([
        'id' => 'phien-tren-may-khac',
        'user_id' => $user->id,
        'ip_address' => '10.0.0.2',
        'user_agent' => 'May khac',
        'payload' => '',
        'last_activity' => time(),
    ]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->put(route('dashboard.password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasErrors('current_password');

    $this->assertDatabaseHas('sessions', ['id' => 'phien-tren-may-khac']);
    expect($user->fresh()->remember_token)->toBe($oldRememberToken);
});

test('đổi mật khẩu không xóa phiên của user khác', function () {
    config(['session.driver' => 'database']);
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    DB::table('sessions')->insert([
        'id' => 'phien-cua-user-khac',
        'user_id' => $otherUser->id,
        'ip_address' => '10.0.0.3',
        'user_agent' => 'May khac nua',
        'payload' => '',
        'last_activity' => time(),
    ]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->put(route('dashboard.password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('sessions', ['id' => 'phien-cua-user-khac']);
});

test('phiên hiện tại của user được giữ lại khi đổi mật khẩu', function () {
    config(['session.driver' => 'database']);
    $user = User::factory()->create();

    $currentSessionId = str_repeat('a', 40);
    session()->setId($currentSessionId);
    DB::table('sessions')->insert([
        [
            'id' => $currentSessionId,
            'user_id' => $user->id,
            'ip_address' => '10.0.0.1',
            'user_agent' => 'May hien tai',
            'payload' => '',
            'last_activity' => time(),
        ],
        [
            'id' => 'phien-tren-may-khac',
            'user_id' => $user->id,
            'ip_address' => '10.0.0.2',
            'user_agent' => 'May khac',
            'payload' => '',
            'last_activity' => time(),
        ],
    ]);

    app(LogoutOtherSessions::class)->handle($user);

    $this->assertDatabaseHas('sessions', ['id' => $currentSessionId]);
    $this->assertDatabaseMissing('sessions', ['id' => 'phien-tren-may-khac']);
});
