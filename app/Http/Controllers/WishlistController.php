<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    private const PER_PAGE = 12;

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $books = Book::query()
            ->visibleToCustomers()
            ->whereHas('wishlistItems', function ($query) use ($user): void {
                $query->where('user_id', $user->id);
            })
            ->with(['category', 'covers'])
            ->withExists([
                'wishlistItems as is_wishlisted' => fn ($query) => $query->where('user_id', $user->id),
            ])
            ->withAvg('ratings', 'rating')
            ->withCount('ratings')
            ->orderByDesc(
                WishlistItem::query()
                    ->select('created_at')
                    ->whereColumn('wishlist_items.book_id', 'books.id')
                    ->where('wishlist_items.user_id', $user->id)
                    ->limit(1)
            )
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('wishlist.index', [
            'title' => __('Wishlist'),
            'books' => $books,
        ]);
    }

    public function toggle(Request $request, Book $book): JsonResponse|RedirectResponse
    {
        abort_unless(
            Book::query()->visibleToCustomers()->whereKey($book->id)->exists(),
            404
        );

        /** @var User $user */
        $user = $request->user();

        $existing = WishlistItem::query()
            ->where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();
            $wishlisted = false;
            $message = __('Removed from wishlist.');
        } else {
            WishlistItem::query()->firstOrCreate([
                'user_id' => $user->id,
                'book_id' => $book->id,
            ]);
            $wishlisted = true;
            $message = __('Added to wishlist.');
        }

        $wishlistCount = WishlistItem::query()
            ->where('user_id', $user->id)
            ->whereHas('book', fn ($query) => $query->visibleToCustomers())
            ->count();

        if ($request->expectsJson()) {
            return response()->json([
                'wishlisted' => $wishlisted,
                'wishlist_count' => $wishlistCount,
                'message' => $message,
            ]);
        }

        return back()->with('status', $message);
    }
}
