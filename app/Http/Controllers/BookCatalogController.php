<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookIndexRequest;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\Category;
use App\Models\OrderItem;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class BookCatalogController extends Controller
{
    /** Số sách trên một trang (BR-18). */
    private const PER_PAGE = 12;

    /**
     * SP-01, SP-02, SP-03: danh sách sách kèm tìm kiếm, lọc, sắp xếp.
     */
    public function index(BookIndexRequest $request): View
    {
        $filters = $request->validated();
        $userId = $request->user()?->id;

        $query = Book::query()
            ->select('books.*')
            ->visibleToCustomers()
            ->with(['category', 'covers'])
            ->withExists([
                'wishlistItems as is_wishlisted' => fn ($q) => $q->where('user_id', $userId ?? 0),
            ])
            ->withAvg('ratings', 'rating')
            ->withCount('ratings');

        $keyword = trim((string) ($filters['q'] ?? ''));

        if ($keyword !== '') {
            $digits = (string) preg_replace('/\D/', '', $keyword);

            $query->where(
                /** @param  Builder<Book>  $inner */
                function (Builder $inner) use ($keyword, $digits): void {
                    $inner->where('title', 'like', '%'.$keyword.'%')
                        ->orWhere('author', 'like', '%'.$keyword.'%');

                    if (strlen($digits) === 10 || strlen($digits) === 13) {
                        $inner->orWhere('isbn', $digits);
                    }
                }
            );
        }

        if (! empty($filters['category'])) {
            $query->whereRelation('category', 'slug', $filters['category']);
        }

        if (! empty($filters['publisher'])) {
            $query->where('publisher', $filters['publisher']);
        }

        if (isset($filters['min_price']) || isset($filters['max_price'])) {
            $query->whereHas(
                'covers',
                /** @param  Builder<BookCover>  $coverQuery */
                function (Builder $coverQuery) use ($filters): void {
                    if (isset($filters['min_price'])) {
                        $coverQuery->where('price', '>=', (int) $filters['min_price']);
                    }

                    if (isset($filters['max_price'])) {
                        $coverQuery->where('price', '<=', (int) $filters['max_price']);
                    }
                }
            );
        }

        if (isset($filters['min_rating'])) {
            $query->whereRaw(
                '(SELECT COALESCE(AVG(book_ratings.rating), 0) FROM book_ratings WHERE book_ratings.book_id = books.id) >= ?',
                [(int) $filters['min_rating']]
            );
        }

        $query = match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price')->orderBy('id'),
            'bestseller' => $query
                ->selectSub(
                    OrderItem::query()
                        ->selectRaw('COALESCE(SUM(order_items.quantity), 0)')
                        ->join('orders', 'orders.id', '=', 'order_items.order_id')
                        ->whereColumn('order_items.book_id', 'books.id')
                        ->where('orders.status', '!=', 'cancelled'),
                    'sold'
                )
                ->orderByDesc('sold')
                ->orderByDesc('books.id'),
            'rating_desc' => $query
                ->orderByRaw('COALESCE(ratings_avg_rating, 0) DESC')
                ->orderByDesc('ratings_count')
                ->orderByDesc('books.id'),
            default => $query->orderByDesc('id'),
        };

        return view('books.index', [
            'title' => __('All books'),
            'books' => $query->paginate(self::PER_PAGE)->withQueryString(),
            'categories' => Category::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'publishers' => Book::query()
                ->visibleToCustomers()
                ->distinct()
                ->orderBy('publisher')
                ->pluck('publisher'),
            'filters' => $filters,
        ]);
    }

    /**
     * SP-04: trang chi tiết một cuốn sách.
     */
    public function show(string $slug): View
    {
        $userId = auth()->id();

        $book = Book::query()
            ->visibleToCustomers()
            ->where('slug', $slug)
            ->with(['category', 'covers'])
            ->withExists([
                'wishlistItems as is_wishlisted' => fn ($q) => $q->where('user_id', $userId ?? 0),
            ])
            ->withAvg('ratings', 'rating')
            ->withCount('ratings')
            ->firstOrFail();

        $relatedBooks = Book::query()
            ->visibleToCustomers()
            ->where('category_id', $book->category_id)
            ->whereKeyNot($book->id)
            ->with(['category', 'covers'])
            ->withExists([
                'wishlistItems as is_wishlisted' => fn ($q) => $q->where('user_id', $userId ?? 0),
            ])
            ->withAvg('ratings', 'rating')
            ->withCount('ratings')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        return view('books.show', [
            'title' => $book->title,
            'book' => $book,
            'relatedBooks' => $relatedBooks,
        ]);
    }
}
