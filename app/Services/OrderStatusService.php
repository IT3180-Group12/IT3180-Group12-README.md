<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Order;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderStatusService
{
    public function updateStatus(Order $order, string $nextStatus, int $actorId, ?string $adminNote = null): Order
    {
        if (! in_array($nextStatus, Order::STATUSES, true)) {
            throw new InvalidArgumentException('Trạng thái đơn hàng không hợp lệ.');
        }

        if (! $order->canTransitionTo($nextStatus)) {
            throw new InvalidArgumentException(
                "Không thể chuyển đơn hàng từ [{$order->status}] sang [{$nextStatus}]."
            );
        }

        return DB::transaction(function () use ($order, $nextStatus, $actorId, $adminNote) {
            $order->loadMissing('items');

            if ($nextStatus === Order::STATUS_CANCELLED && $order->status !== Order::STATUS_CANCELLED) {
                foreach ($order->items as $item) {
                    $book = Book::query()->lockForUpdate()->find($item->book_id);

                    if ($book) {
                        $book->increment('stock', $item->quantity);

                        StockMovement::query()->create([
                            'book_id' => $book->id,
                            'book_cover_id' => $item->book_cover_id,
                            'order_id' => $order->id,
                            'user_id' => $actorId,
                            'type' => 'cancel_return',
                            'quantity_change' => $item->quantity,
                            'note' => $adminNote ?: "Hoàn kho do hủy đơn hàng #{$order->id}",
                        ]);
                    }
                }

                if ($order->payment_status === Order::PAYMENT_PAID) {
                    $order->payment_status = Order::PAYMENT_REFUNDED;
                }
            }

            if ($nextStatus === Order::STATUS_COMPLETED) {
                $order->payment_status = Order::PAYMENT_PAID;
            }

            $order->status = $nextStatus;
            $order->save();

            return $order->fresh(['user', 'items']);
        });
    }
}