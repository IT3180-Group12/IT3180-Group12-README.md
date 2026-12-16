<?php

namespace App\Livewire\Admin\Inventory;

use App\Models\Book;
use App\Models\BookCover;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Services\BookCoverService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

/**
 * Quản lý tồn kho tập trung (QT-02 / M16): ngưỡng "Sắp hết hàng" (BR-17), lọc loại bìa cần nhập,
 * nhập kho nhanh và lịch sử biến động kho gần nhất.
 */
#[Layout('layouts.admin')]
class Index extends Component
{
    use WithPagination;

    /** Giới hạn trên của ngưỡng sắp hết để tránh nhập nhầm số quá lớn. */
    public const MAX_LOW_STOCK_THRESHOLD = 1000;

    /** Số dòng lịch sử biến động kho gần nhất hiển thị trên trang. */
    public const RECENT_MOVEMENTS_LIMIT = 20;

    /**
     * Bộ lọc nhanh: attention = cần nhập (sắp hết + hết hàng), low_stock = sắp hết, out_of_stock = hết hàng.
     *
     * @var list<string>
     */
    public const FILTERS = ['attention', 'low_stock', 'out_of_stock'];

    public const DEFAULT_FILTER = 'attention';

    // #[Url]: giữ bộ lọc trên thanh địa chỉ (?filter=out_of_stock) để F5 / quay lại không mất lọc
    #[Url(except: self::DEFAULT_FILTER)]
    public string $filter = self::DEFAULT_FILTER;

    // Ô nhập ngưỡng để dạng chuỗi: giữ nguyên giá trị người dùng gõ, kiểm tra hợp lệ ở server
    public string $threshold = '';

    // Modal nhập kho nhanh cho một loại bìa
    public bool $showImportModal = false;

    public ?int $importCoverId = null;

    public string $importQuantity = '10';

    public string $importNote = '';

    public ?string $feedback = null;

    public string $feedbackType = 'success';

    public function mount(): void
    {
        Gate::authorize('admin');

        $this->threshold = (string) BookCover::lowStockThreshold();
        $this->filter = $this->normalizeFilter($this->filter);
    }

    public function setFilter(string $filter): void
    {
        Gate::authorize('admin');

        $this->filter = $this->normalizeFilter($filter);
        $this->resetPage();
    }

    /**
     * Lưu ngưỡng cảnh báo "Sắp hết hàng" (BR-17) vào bảng settings.
     */
    public function saveThreshold(): void
    {
        Gate::authorize('admin');

        $validated = $this->validate([
            'threshold' => ['required', 'integer', 'min:1', 'max:'.self::MAX_LOW_STOCK_THRESHOLD],
        ], [
            'threshold.required' => __('Please enter the low-stock threshold.'),
            'threshold.integer' => __('The low-stock threshold must be a whole number.'),
            'threshold.min' => __('The low-stock threshold must be at least :min.'),
            'threshold.max' => __('The low-stock threshold may not exceed :max.'),
        ]);

        $value = (int) $validated['threshold'];
        Setting::set('low_stock_threshold', $value);

        $this->threshold = (string) $value;
        $this->feedback = __('Low-stock threshold updated to :count.', ['count' => $value]);
        $this->feedbackType = 'success';
    }

    public function openImport(int $coverId): void
    {
        Gate::authorize('admin');

        if (! BookCover::query()->whereKey($coverId)->exists()) {
            $this->feedback = __('Selected cover variant does not exist.');
            $this->feedbackType = 'error';

            return;
        }

        $this->resetValidation();
        $this->importCoverId = $coverId;
        $this->importQuantity = '10';
        $this->importNote = '';
        $this->showImportModal = true;
    }

    public function closeImport(): void
    {
        $this->showImportModal = false;
        $this->resetValidation();
        $this->reset(['importCoverId', 'importNote']);
        $this->importQuantity = '10';
    }

    /**
     * Nhập thêm hàng cho loại bìa đang chọn: cộng tồn nguyên tử và ghi nhật ký kho qua BookCoverService.
     */
    public function importStock(BookCoverService $bookCoverService): void
    {
        Gate::authorize('admin');

        $validated = $this->validate([
            'importCoverId' => ['required', 'integer', 'exists:book_covers,id'],
            'importQuantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'importNote' => ['nullable', 'string', 'max:255'],
        ], [
            'importCoverId.required' => __('Please select a cover variant to import.'),
            'importCoverId.exists' => __('Selected cover variant does not exist.'),
            'importQuantity.required' => __('Import quantity is required.'),
            'importQuantity.integer' => __('Import quantity must be an integer.'),
            'importQuantity.min' => __('Import quantity must be at least 1.'),
            'importQuantity.max' => __('Import quantity may not exceed :max.'),
            'importNote.max' => __('Import note may not exceed :max characters.'),
        ]);

        $quantity = (int) $validated['importQuantity'];
        $note = trim((string) ($validated['importNote'] ?? ''));
        $actorId = Auth::id();

        try {
            $cover = $bookCoverService->adjustStock(
                (int) $validated['importCoverId'],
                $quantity,
                'import',
                null,
                is_numeric($actorId) ? (int) $actorId : null,
                $note !== '' ? $note : null,
            );
        } catch (ModelNotFoundException|RuntimeException) {
            $this->feedback = __('Could not import stock. Please try again.');
            $this->feedbackType = 'error';

            return;
        }

        $cover->loadMissing('book');
        $this->closeImport();

        $this->feedback = __('Imported +:qty for ":title" (:cover). Current stock: :stock.', [
            'qty' => $quantity,
            'title' => $cover->book?->title,
            'cover' => $cover->coverLabel(),
            'stock' => $cover->stock,
        ]);
        $this->feedbackType = 'success';
    }

    public function render(): View
    {
        Gate::authorize('admin');

        $threshold = BookCover::lowStockThreshold();
        $filter = $this->normalizeFilter($this->filter);

        $covers = BookCover::query()
            ->with('book')
            ->when($filter === 'low_stock', static fn (Builder $query) => $query->lowStock())
            ->when($filter === 'out_of_stock', static fn (Builder $query) => $query->outOfStock())
            ->when($filter === 'attention', static fn (Builder $query) => $query->where('stock', '<=', $threshold))
            ->orderBy('stock')
            ->orderBy(Book::query()->select('title')->whereColumn('books.id', 'book_covers.book_id'))
            ->orderBy('id')
            ->paginate(20);

        $lowStockCount = BookCover::query()->lowStock()->count();
        $outOfStockCount = BookCover::query()->outOfStock()->count();

        $importingCover = $this->showImportModal && $this->importCoverId !== null
            ? BookCover::query()->with('book')->find($this->importCoverId)
            : null;

        // Lịch sử biến động kho gần nhất (nhập kho, bán hàng, hoàn kho...) theo thời gian xảy ra,
        // cùng thời điểm thì dòng ghi sau lên trước; nạp sẵn quan hệ để tránh N+1
        $recentMovements = StockMovement::query()
            ->with(['book', 'bookCover', 'user', 'order'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::RECENT_MOVEMENTS_LIMIT)
            ->get();

        return view('livewire.admin.inventory.index', [
            'lowStockThreshold' => $threshold,
            'recentMovements' => $recentMovements,
            'importingCover' => $importingCover,
            'covers' => $covers,
            'lowStockCount' => $lowStockCount,
            'outOfStockCount' => $outOfStockCount,
            'filterCounts' => [
                'attention' => $lowStockCount + $outOfStockCount,
                'low_stock' => $lowStockCount,
                'out_of_stock' => $outOfStockCount,
            ],
        ])->title(__('Inventory management'));
    }

    private function normalizeFilter(string $filter): string
    {
        return in_array($filter, self::FILTERS, true) ? $filter : self::DEFAULT_FILTER;
    }
}
