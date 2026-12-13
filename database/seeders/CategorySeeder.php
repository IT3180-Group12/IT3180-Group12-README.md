<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['id' => 1, 'name' => 'Văn học', 'slug' => 'van-hoc'],
            ['id' => 2, 'name' => 'Tâm lý - Kỹ năng sống', 'slug' => 'tam-ly-ky-nang-song'],
            ['id' => 3, 'name' => 'Kinh tế', 'slug' => 'kinh-te'],
            ['id' => 4, 'name' => 'Lịch sử - Chính trị', 'slug' => 'lich-su-chinh-tri'],
            ['id' => 5, 'name' => 'Nuôi dạy con', 'slug' => 'nuoi-day-con'],
            ['id' => 6, 'name' => 'Tiểu sử - Hồi ký', 'slug' => 'tieu-su-hoi-ky'],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(
                ['id' => $cat['id']],
                [
                    'name' => $cat['name'],
                    'slug' => $cat['slug'],
                ],
            );
        }
    }
}
