<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = [
        'cart_id',
        'book_id',
        'book_cover_id',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'cart_id' => 'integer',
            'book_id' => 'integer',
            'book_cover_id' => 'integer',
            'quantity' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $item): void {
            $cover = BookCover::resolveForModel($item);
            $item->book_id = $cover->book_id;
        });
    }

    /**
     * @return BelongsTo<Cart, $this>
     */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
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
