<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookCover;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $books = [
            [
                'id' => 1,
                'category_id' => 1,
                'title' => 'Clean Code: A Handbook of Agile Software Craftsmanship',
                'slug' => 'clean-code',
                'author' => 'Robert C. Martin',
                'publisher' => 'Prentice Hall',
                'isbn' => '9780132350884',
                'publish_year' => 2008,
                'pages' => 464,
                'price' => 350000,
                'stock' => 48,
                'description' => 'Cuốn sách kinh điển về cách viết code sạch, dễ bảo trì và mở rộng.',
                'image' => 'books/clean-code.jpg',
                'cover_type' => BookCover::COVER_PAPERBACK,
                'is_active' => true,
                'extra_covers' => [
                    ['cover_type' => BookCover::COVER_HARDCOVER, 'price' => 480000, 'stock' => 4],
                ],
            ],
            [
                'id' => 2,
                'category_id' => 1,
                'title' => 'Designing Data-Intensive Applications',
                'slug' => 'designing-data-intensive-applications',
                'author' => 'Martin Kleppmann',
                'publisher' => "O'Reilly Media",
                'isbn' => '9781449373320',
                'publish_year' => 2017,
                'pages' => 616,
                'price' => 520000,
                'stock' => 30,
                'description' => 'Nguyên lý thiết kế hệ thống dữ liệu phân tán, tin cậy và có khả năng mở rộng cao.',
                'image' => 'books/ddia.jpg',
                'cover_type' => BookCover::COVER_HARDCOVER,
                'is_active' => true,
                'extra_covers' => [],
            ],
            [
                'id' => 3,
                'category_id' => 4,
                'title' => 'Đắc Nhân Tâm',
                'slug' => 'dac-nhan-tam',
                'author' => 'Dale Carnegie',
                'publisher' => 'NXB Tổng hợp TP.HCM',
                'isbn' => '9786045892015',
                'publish_year' => 2021,
                'pages' => 320,
                'price' => 88000,
                'stock' => 99,
                'description' => 'Nghệ thuật thu phục lòng người và đối nhân xử thế kinh điển mọi thời đại.',
                'image' => 'books/dac-nhan-tam.jpg',
                'cover_type' => BookCover::COVER_PAPERBACK,
                'is_active' => true,
                'extra_covers' => [
                    ['cover_type' => BookCover::COVER_HARDCOVER, 'price' => 145000, 'stock' => 0],
                ],
            ],
            [
                'id' => 4,
                'category_id' => 3,
                'title' => 'Nhà Giả Kim',
                'slug' => 'nha-gia-kim',
                'author' => 'Paulo Coelho',
                'publisher' => 'NXB Hội Nhà Văn',
                'isbn' => '9786045389201',
                'publish_year' => 2020,
                'pages' => 228,
                'price' => 79000,
                'stock' => 15,
                'description' => 'Hành trình đi tìm kho báu và lẽ sống của chàng chăn cừu Santiago.',
                'image' => 'books/nha-gia-kim.jpg',
                'cover_type' => BookCover::COVER_PAPERBACK,
                'is_active' => true,
                'extra_covers' => [],
            ],
        ];

        foreach ($books as $data) {
            $extraCovers = $data['extra_covers'];
            unset($data['extra_covers']);

            $book = Book::firstOrCreate(['id' => $data['id']], $data);

            BookCover::firstOrCreate(
                [
                    'book_id' => $book->id,
                    'cover_type' => $data['cover_type'],
                ],
                [
                    'price' => $data['price'],
                    'stock' => $data['stock'],
                ]
            );

            foreach ($extraCovers as $extra) {
                BookCover::firstOrCreate(
                    [
                        'book_id' => $book->id,
                        'cover_type' => $extra['cover_type'],
                    ],
                    [
                        'price' => $extra['price'],
                        'stock' => $extra['stock'],
                    ]
                );
            }

            $book->syncSummaryFromCovers();
        }
    }
}
