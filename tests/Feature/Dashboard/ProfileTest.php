<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('cập nhật tên và số điện thoại hợp lệ', function () {
    $user = User::factory()->create(['phone' => null]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('dashboard.profile.update'), [
            'name' => 'Nguyễn Văn A',
            'phone' => '0912345678',
        ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors();

    $fresh = $user->fresh();
    expect($fresh->name)->toBe('Nguyễn Văn A')
        ->and($fresh->phone)->toBe('0912345678');
});

test('số điện thoại +84 được chuẩn hóa về dạng 0', function () {
    $user = User::factory()->create(['phone' => null]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('dashboard.profile.update'), [
            'name' => $user->name,
            'phone' => '+84 912 345 678',
        ])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->phone)->toBe('0912345678');
});

test('số điện thoại sai định dạng bị từ chối', function () {
    $user = User::factory()->create(['phone' => '0912345678']);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('dashboard.profile.update'), [
            'name' => $user->name,
            'phone' => '0123',
        ])
        ->assertSessionHasErrors('phone');

    expect($user->fresh()->phone)->toBe('0912345678');
});

test('số điện thoại rỗng được lưu thành null', function () {
    $user = User::factory()->create(['phone' => '0912345678']);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('dashboard.profile.update'), [
            'name' => $user->name,
            'phone' => '',
        ])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->phone)->toBeNull();
});

test('tên là bắt buộc', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('dashboard.profile.update'), [
            'name' => '',
            'phone' => '0912345678',
        ])
        ->assertSessionHasErrors('name');
});

test('gửi kèm email khác thì email không đổi', function () {
    $user = User::factory()->create(['email' => 'old@example.com']);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('dashboard.profile.update'), [
            'name' => $user->name,
            'phone' => '0912345678',
            'email' => 'new@example.com',
        ])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->email)->toBe('old@example.com');
});

test('tải ảnh đại diện mới lưu file vào disk public', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('dashboard.profile.update'), [
            'name' => $user->name,
            'phone' => '0912345678',
            'avatar' => UploadedFile::fake()->image('avatar.jpg'),
        ])
        ->assertSessionHasNoErrors();

    $avatar = $user->fresh()->avatar;
    expect($avatar)->not->toBeNull();
    Storage::disk('public')->assertExists($avatar);
});

test('file không phải ảnh bị từ chối', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('dashboard.profile.update'), [
            'name' => $user->name,
            'phone' => '0912345678',
            'avatar' => UploadedFile::fake()->create('document.txt', 10),
        ])
        ->assertSessionHasErrors('avatar');

    expect($user->fresh()->avatar)->toBeNull();
});

test('ảnh lớn hơn 2 MB bị từ chối', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('dashboard.profile.update'), [
            'name' => $user->name,
            'phone' => '0912345678',
            'avatar' => UploadedFile::fake()->image('big.jpg')->size(3000),
        ])
        ->assertSessionHasErrors('avatar');

    expect($user->fresh()->avatar)->toBeNull();
});

test('thay ảnh đại diện thì file cũ bị xóa', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('dashboard.profile.update'), [
            'name' => $user->name,
            'phone' => '0912345678',
            'avatar' => UploadedFile::fake()->image('first.jpg'),
        ])
        ->assertSessionHasNoErrors();

    $first = $user->fresh()->avatar;

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('dashboard.profile.update'), [
            'name' => $user->name,
            'phone' => '0912345678',
            'avatar' => UploadedFile::fake()->image('second.jpg'),
        ])
        ->assertSessionHasNoErrors();

    $second = $user->fresh()->avatar;

    expect($second)->not->toBe($first);
    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($second);
});

test('xóa ảnh đại diện xóa file và cột avatar', function () {
    Storage::fake('public');
    Storage::disk('public')->put('avatars/old.jpg', 'content');
    $user = User::factory()->create(['avatar' => 'avatars/old.jpg']);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->delete(route('dashboard.avatar.destroy'))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing('avatars/old.jpg');
    expect($user->fresh()->avatar)->toBeNull();
});

test('khách chưa đăng nhập không cập nhật được hồ sơ', function () {
    $this->patch(route('dashboard.profile.update'), [
        'name' => 'Nguyễn Văn A',
    ])->assertRedirect(route('login'));
});
