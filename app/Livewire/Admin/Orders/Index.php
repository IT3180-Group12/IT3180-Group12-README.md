<?php

namespace App\Livewire\Admin\Orders;

use App\Exceptions\OrderStatusTransitionException;
use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Danh sách đơn hàng (QT-01): lọc theo trạng thái/ngày, tìm kiếm, phân trang ở server, đổi trạng thái nhanh.
 */
#[Layout('layouts.admin')]
class Index extends Component
{
    use WithPagination;

    /** @var list<string> */
    public const STATUSES = [
        Order::STATUS_PENDING,
        Order::STATUS_CONFIRMED,
        Order::STATUS_SHIPPING,
        Order::STATUS_COMPLETED,
        Order::STATUS_CANCELLED,
    ];

    // #[Url]: giữ bộ lọc trên thanh địa chỉ (?status=pending&q=...) để F5 / quay lại không mất lọc
    #[Url]
    public string $status = 'all';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public ?string $feedback = null;

    public string $feedbackType = 'success';

    public function mount(): void
    {
        Gate::authorize('admin');
    }

    // updatingXxx(): Livewire tự gọi TRƯỚC khi thuộc tính $xxx đổi giá trị → quay về trang 1
    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFrom(): void
    {
        $this->resetPage();
    }

    public function updatingTo(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('status', 'search', 'from', 'to');
        $this->resetPage();
    }

    public function updateStatus(int $orderId, string $status, OrderStatusService $orderStatusService): void
    {
        Gate::authorize('admin'); // action Livewire đi qua /livewire/update, không qua middleware của route

        $order = Order::query()->findOrFail($orderId);

        try {
            $orderStatusService->transition($order, $status, (int) auth()->id());
            $this->feedback = __('Order :code updated.', ['code' => $order->code]);
            $this->feedbackType = 'success';
        } catch (OrderStatusTransitionException $exception) {
            $this->feedback = $exception->getMessage();
            $this->feedbackType = 'error';
        }
    }

    public function render(OrderStatusService $orderStatusService): View
    {
        Gate::authorize('admin');

        $orders = $this->filteredQuery(includeStatus: true)
            ->withSum('items', 'quantity') // → cột ảo items_sum_quantity = tổng số cuốn trong đơn
            ->latest('id')
            ->paginate(20);

        // Số đơn mỗi tab trạng thái (theo tìm kiếm + ngày đang chọn, bỏ qua tab đang chọn)
        $statusCounts = $this->filteredQuery(includeStatus: false)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('livewire.admin.orders.index', [
            'orders' => $orders,
            'statusCounts' => $statusCounts,
            'orderStatusService' => $orderStatusService,
        ])->title(__('Orders'));
    }

    /**
     * @return Builder<Order>
     */
    private function filteredQuery(bool $includeStatus): Builder
    {
        $search = trim($this->search);

        return Order::query()
            ->when($includeStatus && in_array($this->status, self::STATUSES, true),
                fn (Builder $query) => $query->where('status', $this->status))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $q) use ($search): void {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            }))
            ->when($this->isDate($this->from), fn (Builder $query) => $query->whereDate('created_at', '>=', $this->from))
            ->when($this->isDate($this->to), fn (Builder $query) => $query->whereDate('created_at', '<=', $this->to));
    }

    // Chỉ nhận ngày dạng YYYY-MM-DD (giá trị của <input type="date">), bỏ qua giá trị lạ người dùng sửa trên URL
    private function isDate(string $value): bool
    {
        return preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $value) === 1;
    }
}
