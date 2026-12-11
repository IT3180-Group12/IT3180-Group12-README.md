<?php

use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;

test('đặt hàng COD hiển thị hướng dẫn thanh toán khi nhận hàng và không hiển thị mã QR', function () {
    ['user' => $user, 'address' => $address] = customerWithCart([[120000, 5, 2]]);

    $response = $this->actingAs($user)->post(route('orders.store'), [
        'address_id' => $address->id,
        'payment_method' => Order::PAYMENT_COD,
        'checkout_token' => 'pay-cod-1',
    ]);

    $order = Order::query()->sole();
    $response->assertRedirect(route('orders.success', $order));

    expect($order->payment_method)->toBe(Order::PAYMENT_COD)
        ->and($order->payment_status)->toBe(Order::PAYMENT_STATUS_UNPAID)
        ->and($order->total)->toBe(270000);

    $this->actingAs($user)
        ->get(route('orders.success', $order))
        ->assertOk()
        ->assertSee('Hướng dẫn thanh toán khi nhận hàng (COD)')
        ->assertSee('270.000 đ')
        ->assertDontSee('images/qr-bank.png');
});

test('đặt hàng chuyển khoản QR hiển thị ảnh QR tĩnh, thông tin MB Bank, số tiền và nội dung chuyển khoản là mã đơn', function () {
    ['user' => $user, 'address' => $address] = customerWithCart([[250000, 5, 1]]);

    $response = $this->actingAs($user)->post(route('orders.store'), [
        'address_id' => $address->id,
        'payment_method' => Order::PAYMENT_BANK_QR,
        'checkout_token' => 'pay-qr-1',
    ]);

    $order = Order::query()->sole();
    $response->assertRedirect(route('orders.success', $order));

    expect($order->payment_method)->toBe(Order::PAYMENT_BANK_QR)
        ->and($order->payment_status)->toBe(Order::PAYMENT_STATUS_UNPAID)
        ->and($order->total)->toBe(280000);

    $this->actingAs($user)
        ->get(route('orders.success', $order))
        ->assertOk()
        ->assertSee('Hướng dẫn chuyển khoản ngân hàng (Mã QR tĩnh)')
        ->assertSee('images/qr-bank.png')
        ->assertSee('MB Bank')
        ->assertSee('0812942820')
        ->assertSee('NGHIEM MINH KHOI')
        ->assertSee('280.000 đ')
        ->assertSee($order->code)
        ->assertSee('data-copy-field="account_number"', false)
        ->assertSee('data-copy-field="amount"', false)
        ->assertSee('data-copy-field="transfer_content"', false)
        ->assertSee('Tải ảnh QR');
});

test('khi tệp ảnh QR không tồn tại thì từ chối đặt hàng với phương thức bank_qr và không trừ kho', function () {
    config(['bookstore.bank_qr.qr_image_path' => '/images/missing-qr.png']);

    ['user' => $user, 'address' => $address, 'covers' => [$cover]] = customerWithCart([[150000, 5, 1]]);

    $this->actingAs($user)
        ->post(route('orders.store'), [
            'address_id' => $address->id,
            'payment_method' => Order::PAYMENT_BANK_QR,
            'checkout_token' => 'pay-missing-qr',
        ])
        ->assertSessionHasErrors(['payment_method']);

    expect(Order::query()->count())->toBe(0)
        ->and($cover->refresh()->stock)->toBe(5);
});

test('client giả mạo payment_status, shipping_fee hoặc total khi đặt hàng đều bị bỏ qua', function () {
    ['user' => $user, 'address' => $address] = customerWithCart([[100000, 5, 2]]);

    $this->actingAs($user)->post(route('orders.store'), [
        'address_id' => $address->id,
        'payment_method' => Order::PAYMENT_BANK_QR,
        'payment_status' => Order::PAYMENT_STATUS_PAID,
        'shipping_fee' => 0,
        'total' => 1,
        'checkout_token' => 'tamper-test-1',
    ]);

    $order = Order::query()->sole();

    expect($order->payment_status)->toBe(Order::PAYMENT_STATUS_UNPAID)
        ->and($order->shipping_fee)->toBe(30000)
        ->and($order->subtotal)->toBe(200000)
        ->and($order->total)->toBe(230000);
});

test('component payment-methods render an toàn khi thiếu biến errors, chọn mặc định COD và không thu thập thẻ', function () {
    $view = $this->blade('<x-checkout.payment-methods />');

    $view->assertSee('Thanh toán khi nhận hàng (COD)')
        ->assertSee('Chuyển khoản ngân hàng (Mã QR tĩnh)')
        ->assertSee('value="cod"', false)
        ->assertSee('value="bank_qr"', false)
        ->assertDontSee('card_number', false)
        ->assertDontSee('cvv', false);

    config(['bookstore.bank_qr.qr_image_path' => '/images/missing-qr.png']);

    $this->blade('<x-checkout.payment-methods />')
        ->assertSee('Thanh toán khi nhận hàng (COD)')
        ->assertDontSee('value="bank_qr"', false);
});

test('component payment-instructions hiển thị đúng theo 3 trạng thái và thoát mã HTML tránh XSS', function () {
    ['user' => $user, 'address' => $address] = customerWithCart([[100000, 5, 1]]);
    $address->update(['recipient_name' => '<script>alert("xss")</script>']);

    $order = app(OrderService::class)->placeOrder(
        $user,
        $address->id,
        Order::PAYMENT_BANK_QR,
        null,
        'instructions-3-states',
    );

    // 1. Chờ xác nhận + chưa thanh toán: hiện QR và nội dung CK
    $this->blade('<x-orders.payment-instructions :order="$order" />', ['order' => $order])
        ->assertSee('images/qr-bank.png')
        ->assertSee($order->code)
        ->assertSee('130.000 đ');

    // 2. Đã thanh toán & xác nhận: ẩn QR
    $order->update([
        'payment_status' => Order::PAYMENT_STATUS_PAID,
        'status' => Order::STATUS_CONFIRMED,
    ]);

    $this->blade('<x-orders.payment-instructions :order="$order" />', ['order' => $order->refresh()])
        ->assertDontSee('images/qr-bank.png')
        ->assertSee('Đã thanh toán')
        ->assertSee('Cửa hàng đã xác nhận nhận được chuyển khoản cho đơn hàng này.');

    // 3. Đã hủy: ẩn QR
    $order->update([
        'payment_status' => Order::PAYMENT_STATUS_UNPAID,
        'status' => Order::STATUS_CANCELLED,
    ]);

    $this->blade('<x-orders.payment-instructions :order="$order" />', ['order' => $order->refresh()])
        ->assertDontSee('images/qr-bank.png')
        ->assertSee('Đơn hàng đã bị hủy, bạn không cần thực hiện chuyển khoản.');

    // Trang success thoát mã HTML của tên người nhận
    $this->actingAs($user)
        ->get(route('orders.success', $order))
        ->assertOk()
        ->assertDontSee('<script>alert("xss")</script>', false);
});

test('người dùng khác không thể xem trang thành công và thông tin thanh toán của đơn người khác', function () {
    ['user' => $owner, 'address' => $address] = customerWithCart([[100000, 5, 1]]);
    $order = app(OrderService::class)->placeOrder($owner, $address->id, Order::PAYMENT_BANK_QR, null, 'owner-only-qr');

    $this->actingAs(User::factory()->create())
        ->get(route('orders.success', $order))
        ->assertNotFound();
});
