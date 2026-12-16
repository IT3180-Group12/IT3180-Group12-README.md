<?php

namespace App\Models;

use Database\Factories\BookCoverFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class BookCover extends Model
{
    /** @use HasFactory<BookCoverFactory> */
    use HasFactory;

    public const COVER_PAPERBACK = 'paperback';

    public const COVER_HARDCOVER = 'hardcover';

    /** @var list<string> */
    public const ALLOWED_COVER_TYPES = [
        self::COVER_PAPERBACK,
        self::COVER_HARDCOVER,
    ];

    /** Ngưỡng cảnh báo sắp hết theo BR-17. */
    public const LOW_STOCK_THRESHOLD = 5;

    protected $fillable = [
        'book_id',
        'cover_type',
        'price',
        'stock',
    ];

    protected function casts(): array
    {
        return [
            'book_id' => 'integer',
            'price' => 'integer',
            'stock' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (self $cover): void {
            Book::syncSummaryForBookId($cover->book_id);
        });

        static::deleted(function (self $cover): void {
            Book::syncSummaryForBookId($cover->book_id);
        });
    }

    /**
     * Ngưỡng cảnh báo "Sắp hết hàng" (BR-17) dùng chung toàn hệ thống.
     *
     * Lấy từ bảng settings do Admin cấu hình ở trang Tồn kho; chưa có hoặc giá trị không phải
     * số nguyên ≥ 1 thì dùng config('bookstore.low_stock_threshold', 5).
     */
    public static function lowStockThreshold(): int
    {
        $configured = filter_var(Setting::get('low_stock_threshold'), FILTER_VALIDATE_INT);

        if (is_int($configured) && $configured >= 1) {
            return $configured;
        }

        return (int) config('bookstore.low_stock_threshold', 5);
    }

    /**
     * Xác thực book_cover_id từ Model bất kỳ trước khi lưu xuống DB.
     */
    public static function resolveForModel(Model $model): self
    {
        $rawCoverId = $model->getAttribute('book_cover_id');
        $rawBookId = $model->getAttribute('book_id');

        return self::resolveForItem(
            is_numeric($rawCoverId) ? (int) $rawCoverId : null,
            is_numeric($rawBookId) ? (int) $rawBookId : null,
        );
    }

    /**
     * Xác thực book_cover_id tồn tại và khớp với book_id trước khi lưu dòng giao dịch.
     */
    public static function resolveForItem(?int $bookCoverId, ?int $bookId): self
    {
        if ($bookCoverId === null || $bookCoverId <= 0) {
            throw new InvalidArgumentException('Biến thể loại bìa (book_cover_id) là bắt buộc.');
        }

        $cover = self::query()->find($bookCoverId);

        if (! $cover instanceof self) {
            throw new InvalidArgumentException('Biến thể loại bìa không tồn tại.');
        }

        if ($bookId !== null && (int) $cover->book_id !== $bookId) {
            throw new InvalidArgumentException('Biến thể loại bìa không thuộc cuốn sách đã chọn.');
        }

        return $cover;
    }

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Nhãn hiển thị tiếng Việt từ mã loại bìa.
     */
    public static function labelForType(?string $coverType): string
    {
        return match ($coverType) {
            self::COVER_HARDCOVER => __('Hardcover'),
            self::COVER_PAPERBACK => __('Paperback'),
            default => $coverType !== null && $coverType !== '' ? $coverType : __('Paperback'),
        };
    }

    /**
     * Nhãn hiển thị tiếng Việt cho loại bìa.
     */
    public function coverLabel(): string
    {
        return self::labelForType($this->cover_type);
    }

    public function isOutOfStock(): bool
    {
        return $this->stock <= 0;
    }

    public function isLowStock(): bool
    {
        return $this->stock > 0 && $this->stock <= self::lowStockThreshold();
    }

    public function stockStatus(): string
    {
        if ($this->isOutOfStock()) {
            return 'out_of_stock';
        }

        if ($this->isLowStock()) {
            return 'low_stock';
        }

        return 'in_stock';
    }

    public function stockStatusLabel(): string
    {
        return match ($this->stockStatus()) {
            'out_of_stock' => __('Out of stock'),
            'low_stock' => __('Only :count left', ['count' => $this->stock]),
            default => __('In stock'),
        };
    }

    /**
     * Biến thể chỉ được xóa khi chưa phát sinh đơn hàng hoặc nhật ký kho.
     */
    public function canBeDeleted(): bool
    {
        return ! $this->orderItems()->exists()
            && ! $this->stockMovements()->exists();
    }

    /**
     * @param  Builder<BookCover>  $query
     */
    public function scopeLowStock(Builder $query): void
    {
        $query->where('stock', '>', 0)
            ->where('stock', '<=', self::lowStockThreshold());
    }

    /**
     * @param  Builder<BookCover>  $query
     */
    public function scopeOutOfStock(Builder $query): void
    {
        $query->where('stock', '<=', 0);
    }
}
