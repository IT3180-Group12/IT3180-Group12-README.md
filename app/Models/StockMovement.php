<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    public const ALLOWED_TYPES = [
        'import',
        'sale',
        'cancel_return',
        'adjust',
    ];

    protected $fillable = [
        'book_id',
        'book_cover_id',
        'order_id',
        'user_id',
        'type',
        'quantity_change',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'book_id' => 'integer',
            'book_cover_id' => 'integer',
            'order_id' => 'integer',
            'user_id' => 'integer',
            'quantity_change' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $movement): void {
            $cover = BookCover::resolveForModel($movement);
            $movement->book_id = $cover->book_id;
        });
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

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
