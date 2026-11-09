<?php

namespace App\Models;

use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory;

    protected $fillable = [
        'category_id',
        'title',
        'slug',
        'author',
        'publisher',
        'isbn',
        'publish_year',
        'pages',
        'price',
        'stock',
        'description',
        'image',
        'cover_type',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'publish_year' => 'integer',
            'pages' => 'integer',
            'price' => 'integer',
            'stock' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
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
     * Lấy đường dẫn ảnh bìa sách.
     */
    public function coverUrl(): string
    {
        if ($this->image && Storage::disk('public')->exists($this->image)) {
            return Storage::disk('public')->url($this->image);
        }

        $demo = 'images/demo/'.$this->slug.'.svg';

        if (file_exists(public_path($demo))) {
            return asset($demo);
        }

        return asset('images/book-placeholder.svg');
    }

    /**
     * Chỉ lấy sách và danh mục đang được hiển thị.
     *
     * @param  Builder<Book>  $query
     */
    public function scopeVisibleToCustomers(Builder $query): void
    {
        $query->where('is_active', true)
            ->whereHas('category', function (Builder $q): void {
                $q->where('is_active', true);
            });
    }
}
