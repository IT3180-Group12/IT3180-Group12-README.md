<?php

namespace App\Livewire\Admin\Inventory;

use App\Models\Book;
use App\Models\BookCover;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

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

    public function render(): View
    {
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

        return view('livewire.admin.inventory.index', [
            'lowStockThreshold' => $threshold,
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
