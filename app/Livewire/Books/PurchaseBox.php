<?php

namespace App\Livewire\Books;

use App\Models\Book;
use App\Models\BookCover;
use App\Services\BookCoverService;
use App\Services\CartService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PurchaseBox extends Component
{
    #[Locked]
    public int $bookId;

    #[Locked]
    public ?int $selectedCoverId = null;

    public int|string|null $quantity = 1;

    #[Locked]
    public bool $isBookVisible = true;

    /**
     * Trạng thái tồn kho mới nhất của biến thể đang chọn.
     *
     * @var array{
     *     available: bool,
     *     is_visible: bool,
     *     stock: int,
     *     max_quantity: int,
     *     status: string,
     *     label: string,
     *     price: int,
     *     cover_type: string
     * }|null
     */
    #[Locked]
    public ?array $availability = null;

    #[Locked]
    public ?string $notice = null;

    #[Locked]
    public string $noticeType = 'info';

    public function mount(Book $book, BookCoverService $bookCoverService): void
    {
        $this->bookId = $book->id;

        $covers = $book->relationLoaded('covers')
            ? $book->covers
            : $book->covers()->get();

        // Tự chọn sẵn nếu sách chỉ có đúng một loại bìa
        if ($covers->count() === 1) {
            $onlyCover = $covers->first();

            if ($onlyCover instanceof BookCover) {
                $this->selectedCoverId = $onlyCover->id;
                $this->syncAvailability($bookCoverService, false, null, false);

                return;
            }
        }

        // Bắt buộc khách tự chọn loại bìa khi sách có nhiều biến thể
        $this->selectedCoverId = null;
        $this->isBookVisible = Book::query()
            ->visibleToCustomers()
            ->whereKey($this->bookId)
            ->exists();
    }

    public function selectCover(int $coverId, BookCoverService $bookCoverService): void
    {
        // Chặn chọn biến thể không thuộc cuốn sách đang xem
        $cover = BookCover::query()
            ->whereKey($coverId)
            ->where('book_id', $this->bookId)
            ->first();

        if (! $cover instanceof BookCover) {
            $this->notice = __('Invalid cover variant.');
            $this->noticeType = 'error';

            return;
        }

        $this->selectedCoverId = $cover->id;
        $this->notice = null;
        $this->noticeType = 'info';

        $this->syncAvailability($bookCoverService, false);

        if ($this->selectedCoverId === $cover->id) {
            $this->dispatch(
                'book-cover-selection-changed',
                bookId: $this->bookId,
                label: $cover->coverLabel(),
            );
        }
    }

    public function updatedQuantity(mixed $value, BookCoverService $bookCoverService): void
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            $this->quantity = '';

            return;
        }

        $this->quantity = $this->normalizeQuantity($value);

        if ($this->selectedCoverId !== null) {
            $this->syncAvailability($bookCoverService, false);
        }
    }

    public function normalizeQuantityInput(BookCoverService $bookCoverService): void
    {
        $this->quantity = $this->normalizeQuantity($this->quantity);

        if ($this->selectedCoverId !== null) {
            $this->syncAvailability($bookCoverService, false);
        }
    }

    public function incrementQuantity(BookCoverService $bookCoverService): void
    {
        if ($this->selectedCoverId === null) {
            return;
        }

        $this->quantity = $this->normalizeQuantity($this->quantity) + 1;
        $this->syncAvailability($bookCoverService, false);
    }

    public function decrementQuantity(BookCoverService $bookCoverService): void
    {
        if ($this->selectedCoverId === null) {
            return;
        }

        $this->quantity = max(1, $this->normalizeQuantity($this->quantity) - 1);
        $this->syncAvailability($bookCoverService, false);
    }

    public function refreshStock(BookCoverService $bookCoverService): void
    {
        $this->syncAvailability($bookCoverService, true);
    }

    public function addToCart(BookCoverService $bookCoverService, CartService $cartService): void
    {
        $this->performAddToCart($bookCoverService, $cartService);
    }

    public function buyNow(BookCoverService $bookCoverService, CartService $cartService): void
    {
        if ($this->performAddToCart($bookCoverService, $cartService) && $this->selectedCoverId !== null) {
            $cartService->selectOnlyCover($this->selectedCoverId);
            $this->redirectRoute('checkout.index');
        }
    }

    private function performAddToCart(BookCoverService $bookCoverService, CartService $cartService): bool
    {
        $requestedQuantity = $this->normalizeQuantity($this->quantity);
        $this->quantity = $requestedQuantity;

        if ($this->selectedCoverId === null) {
            $this->isBookVisible = Book::query()
                ->visibleToCustomers()
                ->whereKey($this->bookId)
                ->exists();

            if (! $this->isBookVisible) {
                $this->notice = __('This product is currently unavailable.');
                $this->noticeType = 'error';

                return false;
            }

            $this->notice = __('Please choose a cover type before adding to cart.');
            $this->noticeType = 'warning';

            return false;
        }

        // Kiểm tra lại tồn kho trực tiếp từ DB ngay thời điểm bấm thêm vào giỏ hoặc mua ngay
        $isReady = $this->syncAvailability($bookCoverService, false, $requestedQuantity, true);

        if (! $isReady) {
            return false;
        }

        $result = $cartService->addItem($this->selectedCoverId, $requestedQuantity);

        if ($result['status'] === CartService::STATUS_REJECTED) {
            $this->notice = $result['message'];
            $this->noticeType = 'warning';

            return false;
        }

        // Giữ sự kiện biến thể cho module 2.1.1 và phát thêm cart-updated cho Mini-cart 2.1.3
        $this->dispatch(
            'book-variant-selected',
            bookId: $this->bookId,
            bookCoverId: $this->selectedCoverId,
            quantity: $requestedQuantity,
        );

        $this->dispatch(
            'cart-updated',
            totalQuantity: $result['total_quantity'],
        );

        $this->notice = $result['message'];
        $this->noticeType = $result['status'] === CartService::STATUS_ADJUSTED ? 'warning' : 'success';

        return true;
    }

    private function normalizeQuantity(mixed $value): int
    {
        return is_numeric($value) ? max(1, (int) $value) : 1;
    }

    private function syncAvailability(
        BookCoverService $bookCoverService,
        bool $isPolling,
        ?int $requestedQuantity = null,
        bool $reportOutOfStockNotice = true,
    ): bool {
        if ($this->selectedCoverId === null) {
            $this->isBookVisible = Book::query()
                ->visibleToCustomers()
                ->whereKey($this->bookId)
                ->exists();

            if (! $this->isBookVisible) {
                $this->notice = __('This product is currently unavailable.');
                $this->noticeType = 'error';
            } elseif ($isPolling && $this->noticeType === 'error') {
                $this->notice = null;
                $this->noticeType = 'info';
            }

            return false;
        }

        $qty = $requestedQuantity ?? $this->normalizeQuantity($this->quantity);

        try {
            $result = $bookCoverService->checkStockAvailability($this->selectedCoverId, $qty, $this->bookId);
        } catch (ModelNotFoundException|InvalidArgumentException) {
            $this->selectedCoverId = null;
            $this->availability = null;
            $this->quantity = 1;
            $this->notice = __('The selected cover type no longer exists. Please choose another.');
            $this->noticeType = 'warning';

            $this->dispatch(
                'book-cover-selection-changed',
                bookId: $this->bookId,
                label: null,
            );

            return false;
        }

        $this->availability = $result;
        $this->isBookVisible = $result['is_visible'];

        if (! $result['is_visible']) {
            $this->notice = __('This product is currently unavailable.');
            $this->noticeType = 'error';

            return false;
        }

        if ($result['stock'] <= 0) {
            $this->quantity = 1;

            if ($reportOutOfStockNotice) {
                $this->notice = __('This cover type is currently out of stock.');
                $this->noticeType = 'warning';
            }

            return false;
        }

        // Tự động hạ số lượng về mức tồn tối đa theo quy tắc BR-04
        if ($qty > $result['stock']) {
            $this->quantity = $result['stock'];
            $this->availability['available'] = true;
            $this->notice = __('Only :stock left for this cover type. Quantity has been adjusted.', ['stock' => $result['stock']]);
            $this->noticeType = 'warning';

            return false;
        }

        if (! $isPolling || $this->noticeType !== 'success') {
            $this->notice = null;
            $this->noticeType = 'info';
        }

        return true;
    }

    public function render(): View
    {
        $covers = BookCover::query()
            ->where('book_id', $this->bookId)
            ->orderBy('id')
            ->get();

        if ($covers->isEmpty()) {
            $fallbackPrice = Book::query()->whereKey($this->bookId)->value('price');
            $minPrice = is_numeric($fallbackPrice) ? (int) $fallbackPrice : 0;
            $maxPrice = $minPrice;
        } else {
            $rawMinPrice = $covers->min('price');
            $rawMaxPrice = $covers->max('price');
            $minPrice = is_numeric($rawMinPrice) ? (int) $rawMinPrice : 0;
            $maxPrice = is_numeric($rawMaxPrice) ? (int) $rawMaxPrice : 0;
        }

        $totalStock = (int) $covers->sum('stock');

        return view('livewire.books.purchase-box', [
            'covers' => $covers,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
            'totalStock' => $totalStock,
        ]);
    }
}
