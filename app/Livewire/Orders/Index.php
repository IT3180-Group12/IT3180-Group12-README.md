<?php

namespace App\Livewire\Orders;

use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Danh sách đơn hàng của khách đang đăng nhập (Task 2.3.1).
 */
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $status = 'all';

    #[Url]
    public string $search = '';

    public int $perPage = 10;

    /** @var list<string> */
    private const STATUS_TABS = [
        Order::STATUS_PENDING,
        Order::STATUS_CONFIRMED,
        Order::STATUS_SHIPPING,
        Order::STATUS_COMPLETED,
        Order::STATUS_CANCELLED,
    ];

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /**
     * Nhãn tiếng Việt cho từng tab trạng thái.
     *
     * @return array<string, string>
     */
    public function tabs(): array
    {
        return [
            'all' => 'Tất cả',
            Order::STATUS_PENDING => 'Chờ xác nhận',
            Order::STATUS_CONFIRMED => 'Đã xác nhận',
            Order::STATUS_SHIPPING => 'Đang giao',
            Order::STATUS_COMPLETED => 'Hoàn thành',
            Order::STATUS_CANCELLED => 'Đã hủy',
        ];
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();
        $base = $user->orders();

        $countsByStatus = (clone $base)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = ['all' => (int) $countsByStatus->sum()];
        foreach (self::STATUS_TABS as $tabStatus) {
            $counts[$tabStatus] = (int) ($countsByStatus[$tabStatus] ?? 0);
        }

        $query = (clone $base)
            ->with('items')
            ->latest()
            ->orderByDesc('id');

        if (in_array($this->status, self::STATUS_TABS, true)) {
            $query->where('status', $this->status);
        }

        $keyword = trim($this->search);
        if ($keyword !== '') {
            $term = '%'.$keyword.'%';
            $query->where(function ($inner) use ($term): void {
                $inner->where('code', 'like', $term)
                    ->orWhereHas('items', fn ($items) => $items->where('book_title', 'like', $term));
            });
        }

        return view('livewire.orders.index', [
            'orders' => $query->paginate($this->perPage),
            'counts' => $counts,
            'tabs' => $this->tabs(),
        ]);
    }
}
