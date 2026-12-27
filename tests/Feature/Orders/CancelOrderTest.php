<?php

use App\Exceptions\OrderCancellationException;
use App\Models\BookCover;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\OrderService;

/**
 * Tạo sẵn một đơn "Chờ xác nhận": 2 cuốn A (kho 10) + 1 cuốn B (kho 5).
 *
 * @return array{user: User, order: Order, covers: list<BookCover>}
 */
function pendingOrder(): array
{
    ['user' => $user, 'address' => $address, 'covers' => $covers] = customerWithCart([
        [100000, 10, 2],
        [50000, 5, 1],
    ]);

    $order = app(OrderService::class)->placeOrder($user, $address->id, Order::PAYMENT_COD, null, 'token-'.$user->id);

    return ['user' => $user, 'order' => $order, 'covers' => $covers];
}

test('khách hủy đơn Chờ xác nhận: đơn chuyển Đã hủy và hoàn đúng tồn kho', function () {
    ['user' => $user, 'order' => $order, 'covers' => [$a, $b]] = pendingOrder();
    expect($a->refresh()->stock)->toBe(8)->and($b->refresh()->stock)->toBe(4);

    app(OrderService::class)->cancelByCustomer($user, $order);

    expect($order->refresh()->status)->toBe(Order::STATUS_CANCELLED)
        ->and($a->refresh()->stock)->toBe(10)
        ->and($b->refresh()->stock)->toBe(5)
        ->and((int) StockMovement::query()->where('order_id', $order->id)->where('type', 'cancel_return')->sum('quantity_change'))->toBe(3);
});

test('hủy hai lần không hoàn kho hai lần', function () {
    ['user' => $user, 'order' => $order, 'covers' => [$a]] = pendingOrder();
    $service = app(OrderService::class);

    $service->cancelByCustomer($user, $order);

    expect(fn () => $service->cancelByCustomer($user, $order))
        ->toThrow(OrderCancellationException::class, 'Đơn hàng này đã được hủy trước đó.');
    expect($a->refresh()->stock)->toBe(10);
});

test('đơn Admin đã xác nhận thì khách không hủy được, tồn kho giữ nguyên', function (string $status) {
    ['user' => $user, 'order' => $order, 'covers' => [$a]] = pendingOrder();
    $order->update(['status' => $status]);

    expect(fn () => app(OrderService::class)->cancelByCustomer($user, $order))
        ->toThrow(OrderCancellationException::class);

    expect($order->refresh()->status)->toBe($status)
        ->and($a->refresh()->stock)->toBe(8);
})->with(['confirmed', 'shipping', 'completed']);

test('Admin vừa xác nhận trong lúc khách mở trang: kiểm tra trạng thái mới nhất trong DB', function () {
    ['user' => $user, 'order' => $order, 'covers' => [$a]] = pendingOrder();

    // $order trong bộ nhớ vẫn là pending, nhưng DB đã được Admin đổi sang confirmed
    Order::query()->whereKey($order->id)->update(['status' => 'confirmed']);
    expect($order->status)->toBe(Order::STATUS_PENDING);

    expect(fn () => app(OrderService::class)->cancelByCustomer($user, $order))
        ->toThrow(OrderCancellationException::class, 'liên hệ shop');
    expect($a->refresh()->stock)->toBe(8);
});

test('HTTP: chủ đơn hủy được, quay lại trang trước kèm thông báo', function () {
    ['user' => $user, 'order' => $order] = pendingOrder();

    $this->actingAs($user)
        ->from(route('orders.success', $order))
        ->patch(route('orders.cancel', $order))
        ->assertRedirect(route('orders.success', $order))
        ->assertSessionHas('status');

    expect($order->refresh()->status)->toBe(Order::STATUS_CANCELLED);
});

test('HTTP: khách khác hủy đơn không phải của mình thì nhận 404, đơn không đổi', function () {
    ['order' => $order, 'covers' => [$a]] = pendingOrder();

    $this->actingAs(User::factory()->create())
        ->patch(route('orders.cancel', $order))
        ->assertNotFound();

    expect($order->refresh()->status)->toBe(Order::STATUS_PENDING)
        ->and($a->refresh()->stock)->toBe(8);
});

test('HTTP: đơn đã xác nhận thì quay lại kèm lỗi, chưa đăng nhập thì về trang đăng nhập', function () {
    ['user' => $user, 'order' => $order] = pendingOrder();
    $order->update(['status' => 'confirmed']);

    $this->actingAs($user)
        ->from(route('orders.success', $order))
        ->patch(route('orders.cancel', $order))
        ->assertRedirect(route('orders.success', $order))
        ->assertSessionHasErrors('order');

    auth()->logout();
    $this->patch(route('orders.cancel', $order))->assertRedirect(route('login'));
});

test('đơn đã hủy có tổng biến động kho bằng 0 và tồn kho về đúng ban đầu', function () {
    ['user' => $user, 'order' => $order, 'covers' => [$a, $b]] = pendingOrder();

    app(OrderService::class)->cancelByCustomer($user, $order);

    // Mỗi loại bìa: phần trừ khi đặt (sale) và phần hoàn khi hủy (cancel_return) triệt tiêu nhau
    foreach ([$a, $b] as $cover) {
        $net = (int) StockMovement::query()
            ->where('order_id', $order->id)
            ->where('book_cover_id', $cover->id)
            ->sum('quantity_change');

        expect($net)->toBe(0);
    }

    expect($a->refresh()->stock)->toBe(10)
        ->and($b->refresh()->stock)->toBe(5)
        ->and($a->book->refresh()->stock)->toBe(10);
});

test('DR03: hủy đơn QR giữ lịch sử thu tiền và chỉ hoàn kho một lần', function (bool $paid) {
    ['user' => $user, 'address' => $address, 'covers' => [$a, $b]] = customerWithCart([[100000, 10, 2], [50000, 5, 1]]);
    $service = app(OrderService::class);
    $order = $service->placeOrder($user, $address->id, Order::PAYMENT_BANK_QR, null, 'dr-qr');
    $admin = User::factory()->admin()->create();
    $status = app(\App\Services\OrderStatusService::class);
    if ($paid) {
        $status->confirmBankTransfer($order, $admin->id);
    }
    $time = $order->refresh()->paid_at?->toDateTimeString();
    expect($time !== null)->toBe($paid);
    $service->cancelByCustomer($user, $order);
    expect(fn () => $service->cancelByCustomer($user, $order))->toThrow(OrderCancellationException::class);
    $status->confirmBankTransfer($order, $admin->id);

    expect($order->refresh()->status)->toBe(Order::STATUS_CANCELLED)
        ->and($order->payment_status)->toBe($paid ? Order::PAYMENT_STATUS_REFUNDED : Order::PAYMENT_STATUS_UNPAID)
        ->and($order->paid_at?->toDateTimeString())->toBe($time)
        ->and($order->statusLogs()->where('to_status', Order::STATUS_CANCELLED)->count())->toBe(1)
        ->and($a->refresh()->stock)->toBe(10)
        ->and($b->refresh()->stock)->toBe(5);
})->with(['paid' => [true], 'unpaid' => [false]]);
