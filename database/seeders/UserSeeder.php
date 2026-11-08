<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Tài khoản Quản trị viên (Admin)
        User::firstOrCreate(
            ['email' => 'admin@bookstore.vn'],
            [
                'name' => 'Quản trị viên',
                'password' => Hash::make('Admin@123'),
                'phone' => '0901234567',
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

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
