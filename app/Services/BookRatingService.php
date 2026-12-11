<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookRating;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Nghiệp vụ đánh giá sản phẩm (1–5 sao) dành riêng cho khách hàng đã hoàn thành đơn mua sách.
 *
 * @phpstan-type RatingSummary array{
 *     average: float,
 *     count: int,
 *     distribution: array<int, int>,
 *     percentages: array<int, int>
 * }
 */
class BookRatingService
{
    public function hasPurchasedBook(User $user, int $bookId): bool
    {
        return OrderItem::query()
            ->where('book_id', $bookId)
            ->whereHas(
                'order',
                /** @param  Builder<Order>  $query */
                function (Builder $query) use ($user): void {
                    $query->where('user_id', $user->id)
                        ->where('status', Order::STATUS_COMPLETED);
                }
            )
            ->exists();
    }

    public function canRateBook(?User $user, Book $book): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        $isVisible = Book::query()
            ->visibleToCustomers()
            ->whereKey($book->id)
            ->exists();

        if (! $isVisible) {
            return false;
        }

        return $this->hasPurchasedBook($user, $book->id);
    }

    public function submitRating(User $user, Book $book, int $rating, ?string $comment = null): BookRating
    {
        $isVisible = Book::query()
            ->visibleToCustomers()
            ->whereKey($book->id)
            ->exists();

        if (! $isVisible) {
            throw new DomainException(__('This book is currently unavailable.'));
        }

        if (! $this->hasPurchasedBook($user, $book->id)) {
            throw new DomainException(__('Only customers who have purchased and received this book can rate it.'));
        }

        if ($rating < BookRating::MIN_RATING || $rating > BookRating::MAX_RATING) {
            throw new InvalidArgumentException(__('Rating must be between 1 and 5 stars.'));
        }

        $normalizedComment = $comment !== null ? trim($comment) : null;
        if ($normalizedComment === '') {
            $normalizedComment = null;
        }

        if ($normalizedComment !== null && mb_strlen($normalizedComment) > BookRating::COMMENT_MAX_LENGTH) {
            throw new InvalidArgumentException(__('Your review must not exceed :max characters.', [
                'max' => BookRating::COMMENT_MAX_LENGTH,
            ]));
        }

        return DB::transaction(function () use ($user, $book, $rating, $normalizedComment): BookRating {
            return BookRating::query()->updateOrCreate(
                [
                    'book_id' => $book->id,
                    'user_id' => $user->id,
                ],
                [
                    'rating' => $rating,
                    'comment' => $normalizedComment,
                ]
            );
        });
    }

    public function removeRating(User $user, Book $book): bool
    {
        return DB::transaction(function () use ($user, $book): bool {
            $deleted = BookRating::query()
                ->where('book_id', $book->id)
                ->where('user_id', $user->id)
                ->delete();

            return $deleted > 0;
        });
    }

    /**
     * @return RatingSummary
     */
    public function getSummaryForBook(int $bookId): array
    {
        $counts = BookRating::query()
            ->where('book_id', $bookId)
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $distribution = [];
        $totalCount = 0;
        $weightedSum = 0;

        for ($stars = BookRating::MAX_RATING; $stars >= BookRating::MIN_RATING; $stars--) {
            $rawCount = $counts->get($stars, 0);
            $starCount = is_numeric($rawCount) ? (int) $rawCount : 0;

            $distribution[$stars] = $starCount;
            $totalCount += $starCount;
            $weightedSum += $stars * $starCount;
        }

        $percentages = [];
        for ($stars = BookRating::MAX_RATING; $stars >= BookRating::MIN_RATING; $stars--) {
            $percentages[$stars] = $totalCount > 0
                ? (int) round(($distribution[$stars] / $totalCount) * 100)
                : 0;
        }

        return [
            'average' => $totalCount > 0 ? round($weightedSum / $totalCount, 1) : 0.0,
            'count' => $totalCount,
            'distribution' => $distribution,
            'percentages' => $percentages,
        ];
    }

    public function getUserRating(User $user, int $bookId): ?BookRating
    {
        return BookRating::query()
            ->where('book_id', $bookId)
            ->where('user_id', $user->id)
            ->first();
    }

    /**
     * @return LengthAwarePaginator<int, BookRating>
     */
    public function getRatingsForBook(int $bookId, int $perPage = 5): LengthAwarePaginator
    {
        return BookRating::query()
            ->where('book_id', $bookId)
            ->with('user:id,name')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'ratingsPage');
    }
}
