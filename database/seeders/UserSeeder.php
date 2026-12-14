<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Tài khoản Quản trị viên (Admin) — mật khẩu lấy từ ADMIN_PASSWORD trong .env
        $adminPassword = config('app.admin_password');

        // Server thật mà chưa đặt ADMIN_PASSWORD → dừng hẳn, không tạo admin với mật khẩu mẫu ai cũng biết
        if (app()->isProduction() && blank($adminPassword)) {
            throw new RuntimeException('Chưa đặt ADMIN_PASSWORD trong .env: không thể tạo tài khoản admin trên production.');
        }

        $admin = User::firstOrNew(['email' => 'admin@bookstore.vn']);
        if (! $admin->exists) {
            $admin->forceFill([
                'name' => 'Admin',
                // Máy dev chưa đặt ADMIN_PASSWORD thì dùng mật khẩu mẫu
                'password' => Hash::make(is_string($adminPassword) && $adminPassword !== '' ? $adminPassword : 'Admin@123'),
                'phone' => '0123456789',
                'role' => 'admin',
                'email_verified_at' => now(),
            ])->save();
        }

        // 2. Tài khoản Khách hàng 1 (Customer)
        User::firstOrCreate(
            ['email' => 'vana@gmail.com'],
            [
                'name' => 'Nguyễn Văn A',
                'password' => Hash::make('Password@123'),
                'phone' => '0912345678',
                'role' => 'customer',
                'email_verified_at' => now(),
            ]
        );

        // 3. Tài khoản Khách hàng 2 (Customer)
        User::firstOrCreate(
            ['email' => 'thib@gmail.com'],
            [
                'name' => 'Trần Thị B',
                'password' => Hash::make('Password@123'),
                'phone' => '0987654321',
                'role' => 'customer',
                'email_verified_at' => now(),
            ]
        );
    }
}
