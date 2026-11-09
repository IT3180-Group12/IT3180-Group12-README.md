<?php

namespace Database\Seeders;

use App\Models\Address;
use Illuminate\Database\Seeder;

class AddressSeeder extends Seeder
{
    public function run(): void
    {
        $addresses = [
            [
                'user_id' => 2,
                'recipient_name' => 'Nguyễn Văn A',
                'phone' => '0912345678',
                'street' => 'Số 1 Đại Cồ Việt',
                'ward' => 'Bách Khoa',
                'province' => 'Hà Nội',
                'is_default' => true,
            ],
            [
                'user_id' => 2,
                'recipient_name' => 'Văn phòng A',
                'phone' => '0912345678',
                'street' => 'Tòa nhà FPT, Phố Duy Tân',
                'ward' => 'Dịch Vọng Hậu',
                'province' => 'Hà Nội',
                'is_default' => false,
            ],
            [
                'user_id' => 3,
                'recipient_name' => 'Trần Thị B',
                'phone' => '0987654321',
                'street' => '123 Đường Nguyễn Huệ',
                'ward' => 'Bến Nghé',
                'province' => 'TP. Hồ Chí Minh',
                'is_default' => true,
            ],
        ];

        foreach ($addresses as $addr) {
            Address::firstOrCreate(
                [
                    'user_id' => $addr['user_id'],
                    'street' => $addr['street'],
                ],
                $addr
            );
        }
    }
}
