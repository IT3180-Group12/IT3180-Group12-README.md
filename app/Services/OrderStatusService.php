<?php

namespace App\Services;

use App\Exceptions\OrderStatusTransitionException;
use App\Models\Order;
use App\Models\OrderStatusLog;
use Illuminate\Support\Facades\DB;

/**
 * Đổi trạng thái đơn hàng phía quản trị (QT-01): kiểm tra chuyển tiếp hợp lệ, hoàn kho khi hủy,
 * cập nhật trạng thái thanh toán. Dùng chung cho trang danh sách đơn và trang chi tiết đơn.
 */
class OrderStatusService
{
    /**
     * Trạng thái hiện tại => các trạng thái được phép chuyển tới.
     *
     * @var array<string, list<string>>
     */
    public const ALLOWED_TRANSITIONS = [
        Order::STATUS_PENDING => [Order::STATUS_CONFIRMED, Order::STATUS_CANCELLED],
        Order::STATUS_CONFIRMED => [Order::STATUS_SHIPPING, Order::STATUS_CANCELLED],
        Order::STATUS_SHIPPING => [Order::STATUS_COMPLETED],
        Order::STATUS_COMPLETED => [],
        Order::STATUS_CANCELLED => [],
    ];

    public function __construct(private readonly BookCoverService $bookCoverService) {}

    /**
     * Các trạng thái đơn có thể chuyển tới từ trạng thái hiện tại (để vẽ nút trên giao diện).
     *
     * @return list<string>
     */
    public function nextStatuses(Order $order): array
    {
        return self::ALLOWED_TRANSITIONS[$order->status];
    }

    /**
     * @throws OrderStatusTransitionException
     */
    public function transition(Order $order, string $targetStatus, ?int $actorId): Order
    {
        return DB::transaction(function () use ($order, $targetStatus, $actorId): Order {
            // Khóa đơn rồi đọc lại trạng thái mới nhất: khách hoặc admin khác có thể vừa đổi đơn này
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($order->id);

            if ($lockedOrder->status === $targetStatus) {
                return $lockedOrder;
            }

            // Kiểm tra trực tiếp trên hằng số để PHPStan biết $targetStatus chắc chắn là 1 trong 5 trạng thái hợp lệ
            if (! in_array($targetStatus, self::ALLOWED_TRANSITIONS[$lockedOrder->status], true)) {
                throw new OrderStatusTransitionException(__('Invalid order status transition.'));
            }

            $fromStatus = $lockedOrder->status;

            if ($targetStatus === Order::STATUS_CANCELLED) {
                // Hoàn kho từng dòng, khóa loại bìa theo id tăng dần như khi đặt hàng (tránh deadlock)
                foreach ($lockedOrder->items->sortBy('book_cover_id') as $item) {
                    if ($item->book_cover_id) {
                        $this->bookCoverService->adjustStock(
                            (int) $item->book_cover_id,
                            (int) $item->quantity,
                            'cancel_return',
                            (int) $lockedOrder->id,
                            $actorId,
                            "Hoàn kho do admin hủy đơn {$lockedOrder->code}",
                        );
                    }
                }

                if ($lockedOrder->payment_status === Order::PAYMENT_STATUS_PAID) {
                    $lockedOrder->payment_status = Order::PAYMENT_STATUS_REFUNDED;
                }
            } elseif ($targetStatus === Order::STATUS_COMPLETED && $lockedOrder->payment_status === Order::PAYMENT_STATUS_UNPAID) {
                // Giao thành công = đã thu tiền (COD thu khi giao)
                $lockedOrder->payment_status = Order::PAYMENT_STATUS_PAID;
                $lockedOrder->paid_at = now();
            }

            $lockedOrder->status = $targetStatus;
            $lockedOrder->save();

            OrderStatusLog::query()->create([
                'order_id' => $lockedOrder->id,
                'from_status' => $fromStatus,
                'to_status' => $targetStatus,
                'changed_by' => $actorId,
            ]);

            return $lockedOrder;
        }, 3);
    }

    /**
     * Admin xác nhận đã nhận chuyển khoản cho đơn QR: chỉ đánh dấu đã thanh toán,
     * không đổi trạng thái đơn. Bấm lại nhiều lần không tạo log trùng (idempotent).
     */
    public function confirmBankTransfer(Order $order, int $actorId): Order
    {
        return DB::transaction(function () use ($order, $actorId): Order {
            /** @var Order $locked */
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->isPaid() || ! $locked->isBankQr() || $locked->status === Order::STATUS_CANCELLED) {
                return $locked;
            }

            $locked->forceFill([
                'payment_status' => Order::PAYMENT_STATUS_PAID,
                'paid_at' => now(),
            ])->save();

            OrderStatusLog::query()->create([
                'order_id' => $locked->id,
                'from_status' => $locked->status,
                'to_status' => $locked->status,
                'changed_by' => $actorId,
                'note' => 'Bank transfer confirmed by admin',
            ]);

            return $locked;
        }, 3);
    }
}
