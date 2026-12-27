<?php

namespace App\Services;

use App\Exceptions\OrderCancellationException;
use App\Exceptions\OrderPlacementException;
use App\Models\Address;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private readonly BookCoverService $bookCoverService,
        private readonly PaymentService $paymentService,
    ) {}

    /**
     * Tạo đơn từ giỏ hàng của khách trong một transaction (DH-02).
     *
     * Gọi lại với cùng $checkoutToken sẽ trả về đúng đơn đã tạo, không tạo đơn thứ hai.
     *
     * @param  list<int>|null  $selectedCoverIds
     *
     * @throws OrderPlacementException
     */
    public function placeOrder(
        User $user,
        int $addressId,
        string $paymentMethod,
        ?string $note,
        string $checkoutToken,
        ?array $selectedCoverIds = null,
    ): Order {
        // Admin không được đặt đơn
        if ($user->isAdmin()) {
            throw new OrderPlacementException(__('Admin accounts cannot place orders.'));
        }

        // 1. Chống đặt trùng: token này đã tạo đơn rồi thì trả lại chính đơn đó
        $existingOrder = $this->findOrderByToken($user, $checkoutToken);
        if ($existingOrder instanceof Order) {
            return $existingOrder;
        }

        if (! in_array($paymentMethod, $this->paymentService->allowedMethodCodes(), true)) {
            throw new OrderPlacementException(__('Invalid payment method.'));
        }

        // 2. Địa chỉ phải thuộc về chính khách đang đặt
        $address = Address::query()
            ->where('user_id', $user->id)
            ->whereKey($addressId)
            ->first();

        if (! $address instanceof Address) {
            throw new OrderPlacementException(__('Invalid shipping address.'));
        }

        try {
            // attempts = 3: MySQL hủy một bên khi 2 đơn chặn nhau (deadlock), Laravel tự chạy lại
            return DB::transaction(
                fn (): Order => $this->createOrderInTransaction($user, $address, $paymentMethod, $note, $checkoutToken, $selectedCoverIds),
                3,
            );
            // 3: Gap deadlock thi thu lai toi da 3 lan
        } catch (UniqueConstraintViolationException $exception) {
            // Hai request cùng token chạy song song: request sau đụng unique, trả về đơn của request trước
            $existingOrder = $this->findOrderByToken($user, $checkoutToken);
            if ($existingOrder instanceof Order) {
                return $existingOrder;
            }

            throw $exception;
        }
    }

    /**
     * Khách hủy đơn của chính mình khi đơn còn "Chờ xác nhận" và hoàn kho (DH-04, BR-05).
     *
     * @throws OrderCancellationException
     */
    public function cancelByCustomer(User $user, Order $order): Order
    {
        return DB::transaction(function () use ($user, $order): Order {
            // Khóa đơn rồi đọc lại trạng thái mới nhất: Admin có thể vừa xác nhận đơn
            $lockedOrder = Order::query()
                ->with('items')
                ->whereKey($order->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedOrder instanceof Order || (int) $lockedOrder->user_id !== (int) $user->id) {
                throw new OrderCancellationException(__('Order not found.'));
            }

            if ($lockedOrder->status === Order::STATUS_CANCELLED) {
                throw new OrderCancellationException(__('This order has already been cancelled.'));
            }

            if (! $lockedOrder->canBeCancelledByCustomer()) {
                throw new OrderCancellationException(
                    __('This order has been confirmed by the shop and can no longer be cancelled. Please contact the shop for help.')
                );
            }

            // Hoàn kho từng dòng, khóa loại bìa theo id tăng dần như khi đặt hàng
            foreach ($lockedOrder->items->sortBy('book_cover_id') as $item) {
                $this->bookCoverService->adjustStock(
                    (int) $item->book_cover_id,
                    $item->quantity,
                    'cancel_return',
                    $lockedOrder->id,
                    $user->id,
                    "Hoàn kho do khách hủy đơn {$lockedOrder->code}",
                );
            }

            $previousStatus = $lockedOrder->status;

            // Keep the payment state consistent with OrderStatusService::transition.
            $lockedOrder->status = Order::STATUS_CANCELLED;
            if ($lockedOrder->payment_status === Order::PAYMENT_STATUS_PAID) {
                $lockedOrder->payment_status = Order::PAYMENT_STATUS_REFUNDED;
            }
            $lockedOrder->save();

            OrderStatusLog::query()->create([
                'order_id' => $lockedOrder->id,
                'from_status' => $previousStatus,
                'to_status' => Order::STATUS_CANCELLED,
                'changed_by' => $user->id,
                'note' => 'Cancelled by customer',
            ]);

            return $lockedOrder;
        }, 3);
    }

    /**
     * @param  list<int>|null  $selectedCoverIds
     */
    private function createOrderInTransaction(
        User $user,
        Address $address,
        string $paymentMethod,
        ?string $note,
        string $checkoutToken,
        ?array $selectedCoverIds = null,
    ): Order {
        $normalizedCoverIds = null;

        if ($selectedCoverIds !== null) {
            $normalizedCoverIds = array_values(array_unique(array_filter(
                array_map('intval', $selectedCoverIds),
                fn (int $id): bool => $id > 0,
            )));

            if ($normalizedCoverIds === []) {
                throw new OrderPlacementException(__('Please select at least one item to proceed to checkout.'));
            }
        }

        // 3. Khóa các dòng giỏ hàng của khách để đọc tồn kho mới nhất
        $cartItems = CartItem::query()
            ->whereHas('cart', fn ($query) => $query->where('user_id', $user->id))
            ->when(
                $normalizedCoverIds !== null,
                fn ($query) => $query->whereIn('book_cover_id', $normalizedCoverIds),
            )
            ->orderBy('book_cover_id')
            ->get();

        if ($cartItems->isEmpty()) {
            throw new OrderPlacementException(__('The cart is empty.'));
        }

        // BUG-21: Món đã chọn có thể vừa bị xóa ở tab khác ngay trước khi bấm đặt hàng
        if ($normalizedCoverIds !== null && $cartItems->count() !== count($normalizedCoverIds)) {
            throw new OrderPlacementException(
                __('Some selected items are no longer in your cart. Please review your cart and try again.')
            );
        }

        // 4. Khóa các loại bìa theo thứ tự id tăng dần, đọc tồn kho mới nhất
        $covers = BookCover::query()
            ->with('book')
            ->whereIn('id', $cartItems->pluck('book_cover_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $visibleBookIds = Book::query()
            ->visibleToCustomers()
            ->whereIn('id', $covers->pluck('book_id'))
            ->pluck('id')
            ->all();

        // 5. Kiểm tra toàn bộ giỏ trước, gom mọi vấn đề để báo một lần
        $problems = [];

        foreach ($cartItems as $item) {
            $cover = $covers->get($item->book_cover_id);

            if (! $cover instanceof BookCover || ! in_array($cover->book_id, $visibleBookIds, true)) {
                $problems[] = __('A book in your cart is no longer available. Please remove it from your cart.');

                continue;
            }

            if ($cover->stock < $item->quantity) {
                $problems[] = __('":title" (:cover) only has :stock left, while your cart has :quantity.', [
                    'title' => $cover->book->title,
                    'cover' => $cover->coverLabel(),
                    'stock' => $cover->stock,
                    'quantity' => $item->quantity,
                ]);
            }
        }

        if ($problems !== []) {
            throw new OrderPlacementException(__('Unable to place order. Please update your cart.'), $problems);
        }

        // 6. Tính tiền theo giá hiện tại trong DB (BR-07), không tin giá phía trình duyệt
        $subtotal = 0;
        foreach ($cartItems as $item) {
            $subtotal += $covers[$item->book_cover_id]->price * $item->quantity;
        }

        $shippingFee = (int) config('bookstore.shipping_fee', 30000);

        // 7. Tạo đơn: snapshot người nhận và địa chỉ (BR-06); mã đơn do Order::booted() tự sinh
        $order = Order::query()->create([
            'checkout_token' => $checkoutToken,
            'user_id' => $user->id,
            'recipient_name' => $address->recipient_name,
            'phone' => $address->phone,
            'shipping_address' => $this->formatAddress($address),
            'subtotal' => $subtotal,
            'shipping_fee' => $shippingFee,
            'total' => $subtotal + $shippingFee,
            'payment_method' => $paymentMethod,
            'payment_status' => $this->paymentService->initialPaymentStatus($paymentMethod),
            'status' => Order::STATUS_PENDING,
            'note' => $note,
        ]);

        // 8. Chi tiết đơn (snapshot tên sách, loại bìa, đơn giá) và trừ kho
        foreach ($cartItems as $item) {
            $cover = $covers[$item->book_cover_id];

            OrderItem::query()->create([
                'order_id' => $order->id,
                'book_id' => $cover->book_id,
                'book_cover_id' => $cover->id,
                'book_title' => $cover->book->title,
                'cover_type' => $cover->cover_type,
                'unit_price' => $cover->price,
                'quantity' => $item->quantity,
            ]);

            $this->bookCoverService->adjustStock(
                $cover->id,
                -$item->quantity,
                'sale',
                $order->id,
                $user->id,
                "Xuất kho cho đơn {$order->code}",
            );
        }

        // 9. Đặt xong thì xóa giỏ (cùng transaction: lỗi ở trên thì giỏ vẫn còn nguyên)
        CartItem::query()->whereKey($cartItems->modelKeys())->delete();

        return $order->load('items');
    }

    private function findOrderByToken(User $user, string $checkoutToken): ?Order
    {
        return Order::query()
            ->where('user_id', $user->id)
            ->where('checkout_token', $checkoutToken)
            ->first();
    }

    private function formatAddress(Address $address): string
    {
        $parts = array_filter(
            [$address->street, $address->ward, $address->district, $address->province],
            fn (?string $part): bool => $part !== null && trim($part) !== '',
        );

        return implode(', ', $parts);
    }
}
