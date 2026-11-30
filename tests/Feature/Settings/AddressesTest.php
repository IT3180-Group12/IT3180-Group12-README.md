<?php

use App\Livewire\Settings\Addresses;
use App\Models\Address;
use App\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/**
 * Tạo sẵn một địa chỉ cho người dùng với các trường có thể ghi đè.
 */
function makeAddressFor(User $user, array $overrides = []): Address
{
    return Address::factory()->create([
        'user_id' => $user->id,
        ...$overrides,
    ]);
}

function fillAddress(Testable $component): Testable
{
    return $component
        ->set('recipientName', 'Nguyễn Văn A')
        ->set('phone', '0912345678')
        ->set('province', 'Hà Nội')
        ->set('ward', 'Phường Bách Khoa')
        ->set('street', 'Số 1 Đại Cồ Việt');
}

test('the first address becomes the default', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    fillAddress(Livewire::test(Addresses::class))
        ->call('saveAddress')
        ->assertHasNoErrors();

    $address = $user->addresses()->sole();

    expect($address->is_default)->toBeTrue();
});

test('setting another address as default clears the previous default', function () {
    $user = User::factory()->create();
    $first = makeAddressFor($user, ['is_default' => true]);
    $second = makeAddressFor($user);
    $this->actingAs($user);

    Livewire::test(Addresses::class)
        ->call('setDefaultAddress', $second->id)
        ->assertHasNoErrors();

    expect($first->refresh()->is_default)->toBeFalse()
        ->and($second->refresh()->is_default)->toBeTrue();
});

test('an address can be edited', function () {
    $user = User::factory()->create();
    $address = makeAddressFor($user);
    $this->actingAs($user);

    Livewire::test(Addresses::class)
        ->call('editAddress', $address->id)
        ->set('recipientName', 'Trần Thị B')
        ->set('phone', '0987654321')
        ->set('province', 'Đà Nẵng')
        ->set('ward', 'Phường Hòa Khánh')
        ->set('street', 'Số 2 Nguyễn Văn Linh')
        ->call('saveAddress')
        ->assertHasNoErrors();

    $address->refresh();

    expect($address->recipient_name)->toBe('Trần Thị B')
        ->and($address->phone)->toBe('0987654321')
        ->and($address->province)->toBe('Đà Nẵng');
});

test('deleting the default address promotes another address', function () {
    $user = User::factory()->create();
    $first = makeAddressFor($user, ['is_default' => true]);
    $second = makeAddressFor($user);
    $this->actingAs($user);

    Livewire::test(Addresses::class)->call('deleteAddress', $first->id);

    expect(Address::query()->find($first->id))->toBeNull()
        ->and($second->refresh()->is_default)->toBeTrue();
});

test('a user cannot edit another users address', function () {
    $owner = User::factory()->create();
    $address = makeAddressFor($owner, ['recipient_name' => 'Chủ sở hữu']);
    $intruder = User::factory()->create();
    $this->actingAs($intruder);

    Livewire::test(Addresses::class)
        ->call('editAddress', $address->id)
        ->assertNotFound();

    expect($address->refresh()->recipient_name)->toBe('Chủ sở hữu');
});

test('a user cannot delete another users address', function () {
    $owner = User::factory()->create();
    $address = makeAddressFor($owner);
    $intruder = User::factory()->create();
    $this->actingAs($intruder);

    Livewire::test(Addresses::class)
        ->call('deleteAddress', $address->id)
        ->assertNotFound();

    expect(Address::query()->find($address->id))->not->toBeNull();
});

test('a user cannot set another users address as default', function () {
    $owner = User::factory()->create();
    $address = makeAddressFor($owner);
    $intruder = User::factory()->create();
    $this->actingAs($intruder);

    Livewire::test(Addresses::class)
        ->call('setDefaultAddress', $address->id)
        ->assertNotFound();

    expect($address->refresh()->is_default)->toBeFalse();
});

test('invalid phone number is rejected', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    fillAddress(Livewire::test(Addresses::class))
        ->set('phone', '0123456789')
        ->call('saveAddress')
        ->assertHasErrors(['phone']);

    expect($user->addresses()->count())->toBe(0);
});

test('phone number with +84 prefix is normalized before saving', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    fillAddress(Livewire::test(Addresses::class))
        ->set('phone', '+84 912 345 678')
        ->call('saveAddress')
        ->assertHasNoErrors();

    expect($user->addresses()->sole()->phone)->toBe('0912345678');
});

test('guest is redirected to login', function () {
    $this->get(route('addresses.index'))->assertRedirect(route('login'));
});
