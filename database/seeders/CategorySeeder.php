<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['id' => 1, 'name' => 'Công nghệ thông tin', 'slug' => 'cong-nghe-thong-tin'],
            ['id' => 2, 'name' => 'Kinh tế & Quản trị', 'slug' => 'kinh-te-quan-tri'],
            ['id' => 3, 'name' => 'Văn học & Tiểu thuyết', 'slug' => 'van-hoc-tieu-thuyet'],
            ['id' => 4, 'name' => 'Kỹ năng sống', 'slug' => 'ky-nang-song'],
        ];

        foreach ($categories as $cat) {
            Category::firstOrCreate(['id' => $cat['id']], $cat);
        }
    }
}
