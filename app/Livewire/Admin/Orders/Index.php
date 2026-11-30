<?php

namespace App\Livewire\Admin\Orders;

use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Quản lý đơn hàng')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $statusFilter = 'all';

    #[Url(except: '')]
    public string $paymentMethodFilter = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPaymentMethodFilter(): void
    {
        $this->resetPage();
    }

    public function quickUpdateStatus(int $orderId, string $nextStatus, OrderStatusService $orderStatusService): void
    {
        if (! in_array($nextStatus, Order::STATUSES, true)) {
            session()->flash('error', 'Trạng thái cập nhật không hợp lệ.');
            return;
        }

        $order = Order::query()->findOrFail($orderId);

        try {
            $orderStatusService->updateStatus(
                order: $order,
                nextStatus: $nextStatus,
                actorId: (int) Auth::id(),
            );

            session()->flash('status', "Đã cập nhật đơn hàng #{$order->id} sang trạng thái \"{$order->fresh()->statusLabel()}\".");
        } catch (InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(): View
    {
        $ordersQuery = Order::query()
            ->with(['user'])
            ->withCount('items')
            ->when($this->statusFilter !== 'all' && in_array($this->statusFilter, Order::STATUSES, true), function ($query) {
                $query->where('status', $this->statusFilter);
            })
            ->when($this->paymentMethodFilter !== '', function ($query) {
                $query->where('payment_method', $this->paymentMethodFilter);
            })
            ->when(trim($this->search) !== '', function ($query) {
                $keyword = trim($this->search);
                $cleanId = ltrim($keyword, '#');

                $query->where(function ($sub) use ($keyword, $cleanId) {
                    if (ctype_digit($cleanId)) {
                        $sub->orWhere('id', (int) $cleanId);
                    }

                    $sub->orWhere('recipient_name', 'like', "%{$keyword}%")
                        ->orWhere('phone', 'like', "%{$keyword}%");
                });
            })
            ->latest('created_at');

        $statusCounts = Order::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $totalOrdersCount = (int) $statusCounts->sum();
        $pendingCount = (int) ($statusCounts[Order::STATUS_PENDING] ?? 0);
        $shippingCount = (int) ($statusCounts[Order::STATUS_SHIPPING] ?? 0);

        return view('livewire.admin.orders.index', [
            'orders' => $ordersQuery->paginate(10),
            'statusCounts' => $statusCounts,
            'totalOrdersCount' => $totalOrdersCount,
            'pendingCount' => $pendingCount,
            'shippingCount' => $shippingCount,
        ]);
    }
}