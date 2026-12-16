<?php

namespace App\Livewire\Admin\Inventory;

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
    public function mount(): void
    {
        Gate::authorize('admin');
    }

    public function render(): View
    {
        return view('livewire.admin.inventory.index')
            ->title(__('Inventory management'));
    }
}
