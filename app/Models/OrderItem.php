<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'book_id',
        'book_cover_id',
        'book_title',
        'cover_type',
        'unit_price',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'book_id' => 'integer',
            'book_cover_id' => 'integer',
            'unit_price' => 'integer',
            'quantity' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $item): void {
            $cover = BookCover::resolveForModel($item);
            $item->book_id = $cover->book_id;

            $rawCoverType = $item->getAttribute('cover_type');
            if (! is_string($rawCoverType) || $rawCoverType === '') {
                $item->cover_type = $cover->cover_type;
            }
        });
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * @return BelongsTo<BookCover, $this>
     */
    public function bookCover(): BelongsTo
    {
        return $this->belongsTo(BookCover::class);
    }
}
