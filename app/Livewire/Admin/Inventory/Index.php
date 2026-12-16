<?php

namespace App\Livewire\Admin\Inventory;

use App\Models\BookCover;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Quản lý tồn kho tập trung (QT-02 / M16): ngưỡng "Sắp hết hàng" (BR-17), lọc loại bìa cần nhập,
 * nhập kho nhanh và lịch sử biến động kho gần nhất.
 */
#[Layout('layouts.admin')]
class Index extends Component
{
    /** Giới hạn trên của ngưỡng sắp hết để tránh nhập nhầm số quá lớn. */
    public const MAX_LOW_STOCK_THRESHOLD = 1000;

    // Ô nhập ngưỡng để dạng chuỗi: giữ nguyên giá trị người dùng gõ, kiểm tra hợp lệ ở server
    public string $threshold = '';

    public ?string $feedback = null;

    public string $feedbackType = 'success';

    public function mount(): void
    {
        Gate::authorize('admin');

        $this->threshold = (string) BookCover::lowStockThreshold();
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
        return view('livewire.admin.inventory.index', [
            'lowStockThreshold' => BookCover::lowStockThreshold(),
        ])->title(__('Inventory management'));
    }
}
