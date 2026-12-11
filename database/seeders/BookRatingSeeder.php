<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookRating;
use App\Models\User;
use Illuminate\Database\Seeder;

class BookRatingSeeder extends Seeder
{
    /**
     * Khởi tạo đánh giá mẫu idempotent cho khách hàng đã hoàn thành đơn ở OrderSeeder.
     */
    public function run(): void
    {
        $customerId = User::query()->where('email', 'vana@gmail.com')->value('id');

        if (! is_numeric($customerId)) {
            return;
        }

        $ratings = [
            [
                'book_id' => 1,
                'rating' => 5,
                'comment' => 'Sách trình bày rất rõ ràng, nhiều ví dụ thực tế giúp cải thiện chất lượng code.',
            ],
            [
                'book_id' => 3,
                'rating' => 4,
                'comment' => 'Nội dung hay, bản in đẹp và giao hàng nhanh.',
            ],
        ];

        $existingBookIds = Book::query()
            ->whereIn('id', [1, 3])
            ->pluck('id')
            ->all();

        foreach ($ratings as $entry) {
            if (! in_array($entry['book_id'], $existingBookIds, true)) {
                continue;
            }

            BookRating::firstOrCreate(
                [
                    'book_id' => $entry['book_id'],
                    'user_id' => (int) $customerId,
                ],
                [
                    'rating' => $entry['rating'],
                    'comment' => $entry['comment'],
                ]
            );
        }
    }
}
