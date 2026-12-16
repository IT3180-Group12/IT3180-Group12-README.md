<?php

namespace App\Livewire\Admin;

use App\Models\BookCover;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Trang Tổng quan quản trị: chỉ số liệu tóm tắt + lối tắt, không quản lý đơn ở đây.
 */
#[Layout('layouts.admin')]
class Dashboard extends Component
{
    public function mount(): void
    {
        Gate::authorize('admin');
    }

    public function render(): View
    {
        Gate::authorize('admin');

        // Đếm số đơn theo từng trạng thái bằng 1 câu SQL (GROUP BY), không tải từng đơn về PHP
        $statusCounts = Order::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $countOf = fn (string ...$statuses): int => (int) collect($statuses)
            ->sum(fn (string $status): int => (int) ($statusCounts[$status] ?? 0));

        return view('livewire.admin.dashboard', [
            'totalOrdersCount' => (int) $statusCounts->sum(),
            // BR-12: doanh thu chỉ tính đơn hoàn thành, không gồm phí vận chuyển (= tổng subtotal)
            'totalRevenue' => (int) Order::query()->where('status', Order::STATUS_COMPLETED)->sum('subtotal'),
            'pendingCount' => $countOf(Order::STATUS_PENDING),
            'inProgressCount' => $countOf(Order::STATUS_CONFIRMED, Order::STATUS_SHIPPING),
            'recentOrders' => Order::query()->latest('id')->limit(5)->get(),
            'lowStockCovers' => BookCover::query()
                ->with('book')
                ->where('stock', '<=', BookCover::lowStockThreshold())
                ->orderBy('stock')
                ->limit(5)
                ->get(),
        ])->title(__('Overview'));
    }
}
