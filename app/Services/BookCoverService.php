<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCover;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class BookCoverService
{
    public function assertValidCoverType(string $coverType): void
    {
        if (! in_array($coverType, BookCover::ALLOWED_COVER_TYPES, true)) {
            throw new InvalidArgumentException("Loại bìa '{$coverType}' không hợp lệ.");
        }
    }

    public function assertCoverBelongsToBook(BookCover $cover, int $bookId): void
    {
        if ((int) $cover->book_id !== $bookId) {
            throw new InvalidArgumentException('Biến thể loại bìa không thuộc cuốn sách đã chọn.');
        }
    }

    /**
     * Thêm mới hoặc cập nhật giá và tồn kho cho một loại bìa của sách.
     */
    public function upsertCover(Book $book, string $coverType, int $price, int $stock): BookCover
    {
        $this->assertValidCoverType($coverType);

        if ($price < 1) {
            throw new InvalidArgumentException('Giá loại bìa phải lớn hơn 0.');
        }

        if ($stock < 0) {
            throw new InvalidArgumentException('Tồn kho loại bìa không được âm.');
        }

        return DB::transaction(function () use ($book, $coverType, $price, $stock): BookCover {
            $cover = BookCover::query()->updateOrCreate(
                [
                    'book_id' => $book->id,
                    'cover_type' => $coverType,
                ],
                [
                    'price' => $price,
                    'stock' => $stock,
                ]
            );

            Book::syncSummaryForBookId($book->id);

            return $cover->refresh();
        });
    }

    /**
     * Đồng bộ toàn bộ danh sách loại bìa cho một đầu sách.
     *
     * @param  array<int, array<string, mixed>>  $covers
     * @return Collection<int, BookCover>
     */
    public function syncCovers(Book $book, array $covers): Collection
    {
        if ($covers === []) {
            throw new InvalidArgumentException('Sách phải có ít nhất một loại bìa.');
        }

        $normalized = [];
        $seenTypes = [];

        foreach ($covers as $item) {
            $coverType = isset($item['cover_type']) && is_string($item['cover_type'])
                ? $item['cover_type']
                : '';

            $this->assertValidCoverType($coverType);

            if (in_array($coverType, $seenTypes, true)) {
                throw new InvalidArgumentException("Loại bìa '{$coverType}' bị trùng lặp trong danh sách.");
            }

            if (! isset($item['price']) || ! is_numeric($item['price'])) {
                throw new InvalidArgumentException('Giá loại bìa là bắt buộc.');
            }

            $price = (int) $item['price'];
            if ($price < 1) {
                throw new InvalidArgumentException('Giá loại bìa phải lớn hơn 0.');
            }

            if (! isset($item['stock']) || ! is_numeric($item['stock'])) {
                throw new InvalidArgumentException('Tồn kho loại bìa là bắt buộc.');
            }

            $stock = (int) $item['stock'];
            if ($stock < 0) {
                throw new InvalidArgumentException('Tồn kho loại bìa không được âm.');
            }

            $seenTypes[] = $coverType;
            $normalized[] = [
                'cover_type' => $coverType,
                'price' => $price,
                'stock' => $stock,
            ];
        }

        return DB::transaction(function () use ($book, $normalized, $seenTypes): Collection {
            foreach ($normalized as $row) {
                BookCover::query()->updateOrCreate(
                    [
                        'book_id' => $book->id,
                        'cover_type' => $row['cover_type'],
                    ],
                    [
                        'price' => $row['price'],
                        'stock' => $row['stock'],
                    ]
                );
            }

            // Xóa các loại bìa không còn trong danh sách; khóa ngoại RESTRICT sẽ tự chặn nếu đã phát sinh đơn/nhật ký kho
            BookCover::query()
                ->where('book_id', $book->id)
                ->whereNotIn('cover_type', $seenTypes)
                ->delete();

            Book::syncSummaryForBookId($book->id);

            return $book->covers()->get();
        });
    }

    /**
     * Điều chỉnh tồn kho nguyên tử theo biến thể, ghi nhật ký kho và đồng bộ sách cha.
     */
    public function adjustStock(
        int $bookCoverId,
        int $quantityChange,
        string $type,
        ?int $orderId = null,
        ?int $userId = null,
        ?string $note = null,
    ): BookCover {
        if (! in_array($type, StockMovement::ALLOWED_TYPES, true)) {
            throw new InvalidArgumentException("Loại biến động kho '{$type}' không hợp lệ.");
        }

        return DB::transaction(function () use ($bookCoverId, $quantityChange, $type, $orderId, $userId, $note): BookCover {
            /** @var BookCover $cover */
            $cover = BookCover::query()
                ->whereKey($bookCoverId)
                ->lockForUpdate()
                ->firstOrFail();

            $nextStock = $cover->stock + $quantityChange;
            if ($nextStock < 0) {
                throw new RuntimeException('Tồn kho loại bìa không đủ để thực hiện thao tác.');
            }

            $cover->stock = $nextStock;
            $cover->save();

            StockMovement::query()->create([
                'book_id' => $cover->book_id,
                'book_cover_id' => $cover->id,
                'order_id' => $orderId,
                'user_id' => $userId,
                'type' => $type,
                'quantity_change' => $quantityChange,
                'note' => $note,
            ]);

            Book::syncSummaryForBookId($cover->book_id);

            return $cover->refresh();
        });
    }

    /**
     * Kiểm tra tồn kho thời gian thực trực tiếp từ DB cho một biến thể.
     *
     * @return array{
     *     available: bool,
     *     stock: int,
     *     max_quantity: int,
     *     status: string,
     *     label: string,
     *     price: int,
     *     cover_type: string
     * }
     */
    public function checkStockAvailability(int $bookCoverId, int $requestedQuantity, ?int $expectedBookId = null): array
    {
        /** @var BookCover $cover */
        $cover = BookCover::query()->findOrFail($bookCoverId);

        if ($expectedBookId !== null) {
            $this->assertCoverBelongsToBook($cover, $expectedBookId);
        }

        $stock = $cover->stock;
        $available = $stock > 0 && $requestedQuantity >= 1 && $requestedQuantity <= $stock;

        return [
            'available' => $available,
            'stock' => $stock,
            'max_quantity' => $stock,
            'status' => $cover->stockStatus(),
            'label' => $cover->stockStatusLabel(),
            'price' => $cover->price,
            'cover_type' => $cover->cover_type,
        ];
    }
}
