<?php

namespace App\Livewire\Books;

use App\Models\Book;
use App\Models\BookRating;
use App\Models\User;
use App\Services\BookRatingService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Khối đánh giá sản phẩm (1–5 sao kèm nhận xét ngắn tùy chọn) cho trang chi tiết sách.
 *
 * @phpstan-import-type RatingSummary from BookRatingService
 */
class RatingBox extends Component
{
    use WithPagination;

    #[Locked]
    public int $bookId;

    public ?int $selectedRating = null;

    public string $comment = '';

    #[Locked]
    public bool $hasExistingRating = false;

    #[Locked]
    public ?string $notice = null;

    #[Locked]
    public string $noticeType = 'info';

    public function mount(Book $book, BookRatingService $ratingService): void
    {
        $this->bookId = $book->id;

        $user = Auth::user();
        if ($user instanceof User) {
            $existing = $ratingService->getUserRating($user, $this->bookId);

            if ($existing instanceof BookRating) {
                $this->selectedRating = $existing->rating;
                $this->comment = $existing->comment ?? '';
                $this->hasExistingRating = true;
            }
        }
    }

    public function selectRating(int $stars): void
    {
        if ($stars < BookRating::MIN_RATING || $stars > BookRating::MAX_RATING) {
            return;
        }

        $this->selectedRating = $stars;
        $this->resetValidation('selectedRating');
    }

    public function submitRating(BookRatingService $ratingService): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            $this->notice = __('Please log in to rate this book.');
            $this->noticeType = 'error';

            return;
        }

        $book = Book::query()->find($this->bookId);
        if (! $book instanceof Book) {
            $this->notice = __('This book is currently unavailable.');
            $this->noticeType = 'error';

            return;
        }

        /** @var array{selectedRating: int, comment: string|null} $validated */
        $validated = $this->validate([
            'selectedRating' => ['required', 'integer', 'min:'.BookRating::MIN_RATING, 'max:'.BookRating::MAX_RATING],
            'comment' => ['nullable', 'string', 'max:'.BookRating::COMMENT_MAX_LENGTH],
        ], [
            'selectedRating.required' => __('Please choose a star rating between 1 and 5.'),
            'selectedRating.integer' => __('Rating must be between 1 and 5 stars.'),
            'selectedRating.min' => __('Rating must be between 1 and 5 stars.'),
            'selectedRating.max' => __('Rating must be between 1 and 5 stars.'),
            'comment.max' => __('Your review must not exceed :max characters.', [
                'max' => BookRating::COMMENT_MAX_LENGTH,
            ]),
        ]);

        $wasUpdating = $this->hasExistingRating;

        try {
            $saved = $ratingService->submitRating(
                $user,
                $book,
                (int) $validated['selectedRating'],
                $validated['comment'] ?? null,
            );
        } catch (DomainException|InvalidArgumentException $exception) {
            $this->notice = $exception->getMessage();
            $this->noticeType = 'error';

            return;
        }

        $this->hasExistingRating = true;
        $this->selectedRating = $saved->rating;
        $this->comment = $saved->comment ?? '';
        $this->notice = $wasUpdating
            ? __('Your rating has been updated.')
            : __('Thank you for rating this book.');
        $this->noticeType = 'success';
        $this->resetPage('ratingsPage');

        $summary = $ratingService->getSummaryForBook($this->bookId);

        $this->dispatch(
            'book-rating-updated',
            bookId: $this->bookId,
            average: $summary['average'],
            count: $summary['count'],
        );
    }

    public function deleteRating(BookRatingService $ratingService): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            $this->notice = __('Please log in to rate this book.');
            $this->noticeType = 'error';

            return;
        }

        $book = Book::query()->find($this->bookId);
        if (! $book instanceof Book) {
            $this->notice = __('This book is currently unavailable.');
            $this->noticeType = 'error';

            return;
        }

        $removed = $ratingService->removeRating($user, $book);

        $this->selectedRating = null;
        $this->comment = '';
        $this->hasExistingRating = false;
        $this->resetValidation();

        if (! $removed) {
            $this->notice = __('No rating found to remove.');
            $this->noticeType = 'info';

            return;
        }

        $this->notice = __('Your rating has been removed.');
        $this->noticeType = 'info';
        $this->resetPage('ratingsPage');

        $summary = $ratingService->getSummaryForBook($this->bookId);

        $this->dispatch(
            'book-rating-updated',
            bookId: $this->bookId,
            average: $summary['average'],
            count: $summary['count'],
        );
    }

    public function render(BookRatingService $ratingService): View
    {
        $user = Auth::user();
        $book = Book::query()->find($this->bookId);

        /** @var RatingSummary $summary */
        $summary = $ratingService->getSummaryForBook($this->bookId);
        $ratings = $ratingService->getRatingsForBook($this->bookId);
        $canRate = $book instanceof Book && $ratingService->canRateBook($user instanceof User ? $user : null, $book);

        return view('livewire.books.rating-box', [
            'summary' => $summary,
            'ratings' => $ratings,
            'isAuthenticated' => $user instanceof User,
            'canRate' => $canRate,
            'maxCommentLength' => BookRating::COMMENT_MAX_LENGTH,
        ]);
    }
}
