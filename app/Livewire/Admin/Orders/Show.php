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
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Chi tiết đơn hàng')]
class Show extends Component
{
    public Order $order;

    public string $nextStatus = '';

    public function mount(Order $order): void
    {
        $this->order = $order->load(['user', 'items.book']);
        $this->nextStatus = $this->order->status;
    }

    public function updateOrderStatus(OrderStatusService $orderStatusService): void
    {
        $this->validate([
            'nextStatus' => ['required', 'string', Rule::in(Order::STATUSES)],
        ], [
            'nextStatus.required' => 'Vui lòng chọn trạng thái mới.',
            'nextStatus.in' => 'Trạng thái đơn hàng không hợp lệ.',
        ]);

        try {
            $updatedOrder = $orderStatusService->updateStatus(
                order: $this->order,
                nextStatus: $this->nextStatus,
                actorId: (int) Auth::id(),
            );

            $this->order = $updatedOrder->loadMissing('items.book');
            $this->nextStatus = $this->order->status;

            session()->flash('status', "Đã cập nhật đơn hàng #{$this->order->id} sang trạng thái \"{$this->order->statusLabel()}\".");
        } catch (InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(): View
    {
        return view('livewire.admin.orders.show', [
            'order' => $this->order->loadMissing(['user', 'items.book']),
        ]);
    }
}