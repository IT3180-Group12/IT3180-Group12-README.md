<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Seeder;

class AddressSeeder extends Seeder
{
    public function run(): void
    {
        $userIdsByEmail = User::query()
            ->whereIn('email', ['vana@gmail.com', 'thib@gmail.com'])
            ->pluck('id', 'email');

        $addresses = [
            [
                'user_email' => 'vana@gmail.com',
                'recipient_name' => 'Nguyễn Văn A',
                'phone' => '0912345678',
                'street' => 'Số 1 Đại Cồ Việt',
                'ward' => 'Bách Khoa',
                'province' => 'Hà Nội',
                'is_default' => true,
            ],
            [
                'user_email' => 'vana@gmail.com',
                'recipient_name' => 'Văn phòng A',
                'phone' => '0912345678',
                'street' => 'Tòa nhà FPT, Phố Duy Tân',
                'ward' => 'Dịch Vọng Hậu',
                'province' => 'Hà Nội',
                'is_default' => false,
            ],
            [
                'user_email' => 'thib@gmail.com',
                'recipient_name' => 'Trần Thị B',
                'phone' => '0987654321',
                'street' => '123 Đường Nguyễn Huệ',
                'ward' => 'Bến Nghé',
                'province' => 'TP. Hồ Chí Minh',
                'is_default' => true,
            ],
        ];

        foreach ($addresses as $addr) {
            $userId = $userIdsByEmail[$addr['user_email']] ?? null;
            if (! $userId) {
                continue;
            }

            unset($addr['user_email']);
            $addr['user_id'] = $userId;

            Address::firstOrCreate(
                [
                    'user_id' => $userId,
                    'street' => $addr['street'],
                ],
                $addr
            );
        }
    }
}
