<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Khởi tạo danh mục sách mặc định với trạng thái hoạt động.
     */
    public function run(): void
    {
        $categories = [
            ['id' => 1, 'name' => 'Công nghệ thông tin', 'slug' => 'cong-nghe-thong-tin', 'is_active' => true],
            ['id' => 2, 'name' => 'Kinh tế & Quản trị', 'slug' => 'kinh-te-quan-tri', 'is_active' => true],
            ['id' => 3, 'name' => 'Văn học & Tiểu thuyết', 'slug' => 'van-hoc-tieu-thuyet', 'is_active' => true],
            ['id' => 4, 'name' => 'Kỹ năng sống', 'slug' => 'ky-nang-song', 'is_active' => true],
        ];

        foreach ($categories as $cat) {
            Category::firstOrCreate(['id' => $cat['id']], $cat);
        }
    }
}
