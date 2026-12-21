<?php

namespace App\Livewire\Admin\Orders;

use App\Exceptions\OrderStatusTransitionException;
use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Chi tiết 1 đơn hàng phía quản trị: thông tin khách, địa chỉ giao, sách đã đặt, đổi trạng thái, lịch sử kho của đơn.
 */
#[Layout('layouts.admin')]
class Show extends Component
{
    public Order $order;

    public ?string $feedback = null;

    public string $feedbackType = 'success';

    // Route {order:code} → Laravel tìm Order theo cột code rồi truyền vào đây (route model binding)
    public function mount(Order $order): void
    {
        Gate::authorize('admin');

        $this->order = $order;
    }

    public function updateStatus(int $orderId, string $status, OrderStatusService $orderStatusService): void
    {
        Gate::authorize('admin');
        abort_unless($orderId === $this->order->id, 404);

        try {
            $this->order = $orderStatusService->transition($this->order, $status, (int) auth()->id());
            $this->feedbackType = 'success';
        } catch (OrderStatusTransitionException $exception) {
            $this->order->refresh();
            $this->feedback = $exception->getMessage();
            $this->feedbackType = 'error';
        }
    }

    public function confirmBankTransfer(OrderStatusService $orderStatusService): void
    {
        Gate::authorize('admin');

        $this->order = $orderStatusService->confirmBankTransfer($this->order, (int) auth()->id());
        $confirmed = $this->order->wasChanged('payment_status');
        $this->order->refresh();

        if ($confirmed) {
            $this->feedback = __('Bank transfer confirmed.');
            $this->feedbackType = 'success';

            return;
        }

        $this->feedback = __('Unable to confirm bank transfer for this order.');
        $this->feedbackType = 'error';
    }

    public function render(OrderStatusService $orderStatusService): View
    {
        Gate::authorize('admin');

        $this->order->load(['user', 'items.bookCover', 'statusLogs.changedBy']);

        return view('livewire.admin.orders.show', [
            'nextStatuses' => $orderStatusService->nextStatuses($this->order),
            'stockMovements' => $this->order->stockMovements()->with('user')->latest('id')->get(),
        ])->title(__('Order :code', ['code' => $this->order->code]));
    }
}
