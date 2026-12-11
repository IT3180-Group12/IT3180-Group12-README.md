<?php

use App\Models\Address;
use App\Models\User;

/**
 * Dữ liệu hợp lệ để thêm/sửa địa chỉ.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function dashboardAddressPayload(array $overrides = []): array
{
    return [
        'recipient_name' => 'Nguyễn Văn A',
        'phone' => '0912345678',
        'province' => 'Hà Nội',
        'district' => 'Hai Bà Trưng',
        'ward' => 'Phường Bách Khoa',
        'street' => 'Số 1 Đại Cồ Việt',
        ...$overrides,
    ];
}

test('địa chỉ đầu tiên tự động là mặc định', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('dashboard.addresses.store'), dashboardAddressPayload())
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors();

    expect($user->addresses()->count())->toBe(1)
        ->and($user->addresses()->firstOrFail()->is_default)->toBeTrue();
});

test('thêm địa chỉ có is_default thì mặc định chuyển sang và chỉ có một mặc định', function () {
    $user = User::factory()->create();
    $old = Address::factory()->create(['user_id' => $user->id, 'is_default' => true]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('dashboard.addresses.store'), dashboardAddressPayload(['is_default' => 1]))
        ->assertSessionHasNoErrors();

    expect($old->fresh()->is_default)->toBeFalse()
        ->and($user->addresses()->where('is_default', true)->count())->toBe(1)
        ->and($user->addresses()->latest('id')->firstOrFail()->is_default)->toBeTrue();
});

test('sửa địa chỉ cập nhật đúng các trường', function () {
    $user = User::factory()->create();
    $address = Address::factory()->create(['user_id' => $user->id, 'is_default' => true]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('dashboard.addresses.update', $address), dashboardAddressPayload([
            'recipient_name' => 'Trần Thị B',
            'phone' => '+84 987 654 321',
            'district' => '',
            'street' => 'Số 2 Giải Phóng',
        ]))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors();

    $fresh = $address->fresh();
    expect($fresh->recipient_name)->toBe('Trần Thị B')
        ->and($fresh->phone)->toBe('0987654321')
        ->and($fresh->district)->toBeNull()
        ->and($fresh->street)->toBe('Số 2 Giải Phóng')
        ->and($fresh->is_default)->toBeTrue();
});

test('sửa địa chỉ mặc định không làm đổi cờ mặc định', function () {
    $user = User::factory()->create();
    Address::factory()->create(['user_id' => $user->id, 'is_default' => true]);
    $address = Address::factory()->create(['user_id' => $user->id, 'is_default' => false]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('dashboard.addresses.update', $address), dashboardAddressPayload(['is_default' => 1]))
        ->assertSessionHasNoErrors();

    expect($address->fresh()->is_default)->toBeFalse()
        ->and($user->addresses()->where('is_default', true)->count())->toBe(1);
});

test('đặt địa chỉ làm mặc định', function () {
    $user = User::factory()->create();
    Address::factory()->create(['user_id' => $user->id, 'is_default' => true]);
    $address = Address::factory()->create(['user_id' => $user->id, 'is_default' => false]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('dashboard.addresses.default', $address))
        ->assertSessionHasNoErrors();

    expect($address->fresh()->is_default)->toBeTrue()
        ->and($user->addresses()->where('is_default', true)->count())->toBe(1);
});

test('xóa địa chỉ mặc định thì địa chỉ tạo gần nhất còn lại thành mặc định', function () {
    $user = User::factory()->create();
    $default = Address::factory()->create(['user_id' => $user->id, 'is_default' => true]);
    Address::factory()->create(['user_id' => $user->id, 'is_default' => false]);
    $latest = Address::factory()->create(['user_id' => $user->id, 'is_default' => false]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->delete(route('dashboard.addresses.destroy', $default))
        ->assertSessionHasNoErrors();

    expect($latest->fresh()->is_default)->toBeTrue()
        ->and($user->addresses()->where('is_default', true)->count())->toBe(1);
});

test('số điện thoại địa chỉ được chuẩn hóa +84', function () {
    $user = User::factory()->create();
    $address = Address::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('dashboard.addresses.update', $address), dashboardAddressPayload([
            'phone' => '+84 912 345 678',
        ]))
        ->assertSessionHasNoErrors();

    expect($address->fresh()->phone)->toBe('0912345678');
});

test('số điện thoại địa chỉ sai nằm trong bag address, không lọt sang bag mặc định', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('dashboard.addresses.store'), dashboardAddressPayload(['phone' => '0123']))
        ->assertSessionHasErrorsIn('address', ['phone'])
        ->assertSessionDoesntHaveErrors(['phone']);

    expect($user->addresses()->count())->toBe(0);
});

test('lỗi sửa địa chỉ nằm trong bag addressEdit', function () {
    $user = User::factory()->create();
    $address = Address::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('dashboard.addresses.update', $address), dashboardAddressPayload(['phone' => '0123']))
        ->assertSessionHasErrorsIn('addressEdit', ['phone'])
        ->assertSessionDoesntHaveErrors(['phone']);

    expect($address->fresh()->phone)->toBe($address->phone);
});

test('người khác không sửa, đặt mặc định hay xóa được địa chỉ không phải của mình', function () {
    $owner = User::factory()->create();
    $address = Address::factory()->create(['user_id' => $owner->id, 'is_default' => true]);
    $intruder = User::factory()->create();

    $this->actingAs($intruder)
        ->patch(route('dashboard.addresses.update', $address), dashboardAddressPayload())
        ->assertForbidden();

    $this->actingAs($intruder)
        ->patch(route('dashboard.addresses.default', $address))
        ->assertForbidden();

    $this->actingAs($intruder)
        ->delete(route('dashboard.addresses.destroy', $address))
        ->assertForbidden();

    expect(Address::query()->whereKey($address->id)->exists())->toBeTrue();
});

test('sửa địa chỉ không làm đổi snapshot của đơn cũ', function () {
    $user = User::factory()->create();
    $address = Address::factory()->create([
        'user_id' => $user->id,
        'recipient_name' => 'Nguyễn Văn Gốc',
        'phone' => '0912345678',
        'is_default' => true,
    ]);

    $order = dashboardOrderFor($user, [
        'recipient_name' => $address->recipient_name,
        'phone' => $address->phone,
        'shipping_address' => 'Số 1 Đại Cồ Việt, Phường Bách Khoa, Hai Bà Trưng, Hà Nội',
    ]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('dashboard.addresses.update', $address), dashboardAddressPayload([
            'recipient_name' => 'Trần Thị B',
            'phone' => '0987654321',
        ]))
        ->assertSessionHasNoErrors();

    $fresh = $order->fresh();
    expect($fresh->recipient_name)->toBe('Nguyễn Văn Gốc')
        ->and($fresh->phone)->toBe('0912345678')
        ->and($fresh->shipping_address)->toBe('Số 1 Đại Cồ Việt, Phường Bách Khoa, Hai Bà Trưng, Hà Nội');
});
