<?php

use App\Livewire\Settings\Profile;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('profile page is displayed', function () {
    $this->actingAs($user = User::factory()->create());

    $this->get('/settings/profile')->assertOk();
});

test('name and phone number can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('name', 'Test User')
        ->set('phone', '0912345678')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toEqual('Test User');
    expect($user->phone)->toEqual('0912345678');
});

test('phone number is normalized before saving', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('phone', '+84 912 345 678')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($user->refresh()->phone)->toEqual('0912345678');
});

test('invalid phone number is rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('phone', '12345')
        ->call('updateProfileInformation')
        ->assertHasErrors(['phone']);

    expect($user->refresh()->phone)->not->toEqual('12345');
});

test('phone number is optional', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('phone', '')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($user->refresh()->phone)->toBeNull();
});

test('name is required', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('name', '')
        ->call('updateProfileInformation')
        ->assertHasErrors(['name']);
});

test('email cannot be changed from the profile page', function () {
    $user = User::factory()->create();
    $originalEmail = $user->email;

    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('name', 'Test User')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->email)->toEqual($originalEmail);
    expect($user->email_verified_at)->not->toBeNull();
});

test('avatar can be uploaded', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('avatar', UploadedFile::fake()->image('avatar.jpg', 200, 200))
        ->call('saveAvatar')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->avatar)->not->toBeNull();
    Storage::disk('public')->assertExists($user->avatar);
});

test('avatar must be an image', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('avatar', UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'))
        ->call('saveAvatar')
        ->assertHasErrors(['avatar']);

    expect($user->refresh()->avatar)->toBeNull();
});

test('avatar must not exceed two megabytes', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('avatar', UploadedFile::fake()->image('big.jpg')->size(3000))
        ->call('saveAvatar')
        ->assertHasErrors(['avatar']);

    expect($user->refresh()->avatar)->toBeNull();
});

test('replacing the avatar deletes the old file', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('avatar', UploadedFile::fake()->image('first.jpg'))
        ->call('saveAvatar')
        ->set('avatar', UploadedFile::fake()->image('second.jpg'))
        ->call('saveAvatar')
        ->assertHasNoErrors();

    $newPath = $user->refresh()->avatar;

    expect(Storage::disk('public')->allFiles('avatars'))->toHaveCount(1);
    Storage::disk('public')->assertExists($newPath);
});

test('avatar can be removed', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user);

    $component = Livewire::test(Profile::class)
        ->set('avatar', UploadedFile::fake()->image('avatar.jpg'))
        ->call('saveAvatar');

    $path = $user->refresh()->avatar;

    $component->call('removeAvatar');

    expect($user->refresh()->avatar)->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('settings.delete-user-form')
        ->set('password', 'password')
        ->call('deleteUser');

    $response
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('settings.delete-user-form')
        ->set('password', 'wrong-password')
        ->call('deleteUser');

    $response->assertHasErrors(['password']);

    expect($user->fresh())->not->toBeNull();
});

test('user with existing orders cannot delete their account', function () {
    $user = User::factory()->create();

    Order::query()->create([
        'user_id' => $user->id,
        'recipient_name' => 'Nguyễn Văn A',
        'phone' => '0912345678',
        'shipping_address' => 'Số 1 Đại Cồ Việt, Hà Nội',
        'subtotal' => 100000,
        'shipping_fee' => 30000,
        'total' => 130000,
        'payment_method' => 'cod',
        'payment_status' => 'unpaid',
        'status' => 'pending',
    ]);

    $this->actingAs($user);

    $response = Livewire::test('settings.delete-user-form')
        ->set('password', 'password')
        ->call('deleteUser');

    $response->assertHasErrors(['password']);

    expect($user->fresh())->not->toBeNull();
    expect(auth()->check())->toBeTrue();
});
