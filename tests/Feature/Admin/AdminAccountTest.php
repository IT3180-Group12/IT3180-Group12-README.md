<?php

use App\Livewire\Admin\Account;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    // Mật khẩu đủ mạnh cho cả luật production (12+ ký tự, hoa, thường, số, ký hiệu)
    $this->admin = User::factory()->admin()->create(['password' => 'Old#Password2026']);
});

test('admin mở được trang tài khoản và sidebar có link tới trang này', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.account'))
        ->assertOk()
        ->assertSee($this->admin->email);

    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertSee(route('admin.account'));
});

test('admin sửa được tên hiển thị', function () {
    Livewire::actingAs($this->admin)
        ->test(Account::class)
        ->set('name', 'Quản trị viên')
        ->call('updateProfile')
        ->assertHasNoErrors();

    expect($this->admin->fresh()->name)->toBe('Quản trị viên');
});

test('đổi mật khẩu thành công: mật khẩu mới dùng được, các phiên khác bị đăng xuất', function () {
    config(['session.driver' => 'database']);
    DB::table('sessions')->insert([
        'id' => 'phien-tren-may-khac',
        'user_id' => $this->admin->id,
        'ip_address' => '10.0.0.2',
        'user_agent' => 'May khac',
        'payload' => '',
        'last_activity' => time(),
    ]);

    Livewire::actingAs($this->admin)
        ->test(Account::class)
        ->set('current_password', 'Old#Password2026')
        ->set('password', 'New#Password2026')
        ->set('password_confirmation', 'New#Password2026')
        ->call('updatePassword')
        ->assertHasNoErrors()
        ->assertSet('current_password', '') // ô mật khẩu được xóa sau khi đổi
        ->assertSet('password', '');

    expect(Hash::check('New#Password2026', $this->admin->fresh()->password))->toBeTrue();
    $this->assertDatabaseMissing('sessions', ['id' => 'phien-tren-may-khac']);
});

test('nhập sai mật khẩu hiện tại: báo lỗi, mật khẩu giữ nguyên', function () {
    Livewire::actingAs($this->admin)
        ->test(Account::class)
        ->set('current_password', 'Sai#Password2026')
        ->set('password', 'New#Password2026')
        ->set('password_confirmation', 'New#Password2026')
        ->call('updatePassword')
        ->assertHasErrors(['current_password']);

    expect(Hash::check('Old#Password2026', $this->admin->fresh()->password))->toBeTrue();
});

test('nhập lại mật khẩu mới không khớp: báo lỗi', function () {
    Livewire::actingAs($this->admin)
        ->test(Account::class)
        ->set('current_password', 'Old#Password2026')
        ->set('password', 'New#Password2026')
        ->set('password_confirmation', 'Khac#Password2026')
        ->call('updatePassword')
        ->assertHasErrors(['password']);
});

test('sai mật khẩu hiện tại quá 5 lần: bị khóa tạm, kể cả lần nhập đúng sau đó', function () {
    $component = Livewire::actingAs($this->admin)->test(Account::class);

    foreach (range(1, Account::MAX_PASSWORD_ATTEMPTS) as $attempt) {
        $component->set('current_password', 'Sai#Password2026')
            ->set('password', 'New#Password2026')
            ->set('password_confirmation', 'New#Password2026')
            ->call('updatePassword');
    }

    $component->set('current_password', 'Old#Password2026')
        ->set('password', 'New#Password2026')
        ->set('password_confirmation', 'New#Password2026')
        ->call('updatePassword')
        ->assertHasErrors(['current_password']);

    expect(Hash::check('Old#Password2026', $this->admin->fresh()->password))->toBeTrue();
});

test('khách hàng không mở được trang tài khoản admin', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(Account::class)
        ->assertForbidden();
});

test('seeder dùng ADMIN_PASSWORD trong .env khi có', function () {
    config(['app.admin_password' => 'Env#Password2026']);

    $this->seed(UserSeeder::class);

    $admin = User::query()->where('email', 'admin@bookstore.vn')->firstOrFail();
    expect(Hash::check('Env#Password2026', $admin->password))->toBeTrue();
});

test('seeder dừng lại trên production nếu chưa đặt ADMIN_PASSWORD', function () {
    config(['app.admin_password' => null]);
    $this->app['env'] = 'production'; // giả lập APP_ENV=production

    // Gọi thẳng run(): lệnh db:seed trên production sẽ hỏi xác nhận và dừng trước khi tới seeder
    app(UserSeeder::class)->run();
})->throws(RuntimeException::class);

test('mật khẩu mới không hợp lệ nhiều lần không làm khóa đổi mật khẩu', function () {
    $component = Livewire::actingAs($this->admin)->test(Account::class);

    foreach (range(1, Account::MAX_PASSWORD_ATTEMPTS + 1) as $attempt) {
        $component->set('current_password', 'Old#Password2026')
            ->set('password', 'New#Password2026')
            ->set('password_confirmation', 'Khac#Password2026')
            ->call('updatePassword')
            ->assertHasErrors(['password']);
    }

    // Mật khẩu hiện tại đúng, dữ liệu hợp lệ → vẫn đổi được, không bị khóa
    $component->set('current_password', 'Old#Password2026')
        ->set('password', 'New#Password2026')
        ->set('password_confirmation', 'New#Password2026')
        ->call('updatePassword')
        ->assertHasNoErrors();

    expect(Hash::check('New#Password2026', $this->admin->fresh()->password))->toBeTrue();
});

test('tên hiển thị phải từ 2 đến 100 ký tự', function () {
    Livewire::actingAs($this->admin)
        ->test(Account::class)
        ->set('name', 'A')
        ->call('updateProfile')
        ->assertHasErrors(['name' => 'min']);

    Livewire::actingAs($this->admin)
        ->test(Account::class)
        ->set('name', str_repeat('a', 101))
        ->call('updateProfile')
        ->assertHasErrors(['name' => 'max']);
});
