<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Tài khoản Admin
        User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Quản trị viên',
                'email' => 'admin@bookstore.vn',
                'password' => Hash::make('Admin@123'),
                'phone' => '0901234567',
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        // Customer 1
        User::firstOrCreate(
            ['username' => 'nguyenvana'],
            [
                'name' => 'Nguyễn Văn A',
                'email' => 'vana@gmail.com',
                'password' => Hash::make('Password@123'),
                'phone' => '0912345678',
                'role' => 'customer',
                'email_verified_at' => now(),
            ]
        );

        // Customer 2
        User::firstOrCreate(
            ['username' => 'tranthib'],
            [
                'name' => 'Trần Thị B',
                'email' => 'thib@gmail.com',
                'password' => Hash::make('Password@123'),
                'phone' => '0987654321',
                'role' => 'customer',
                'email_verified_at' => now(),
            ]
        );
    }
}
