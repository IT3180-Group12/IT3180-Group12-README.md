<?php

use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-12-01 03:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

test('ảnh mã QR tĩnh tồn tại và là tệp PNG hợp lệ', function () {
    $path = public_path('images/qr-bank.png');

    expect(file_exists($path))->toBeTrue();

    $imageInfo = getimagesize($path);

    expect($imageInfo)->toBeArray()
        ->and($imageInfo['mime'] ?? null)->toBe('image/png')
        ->and($imageInfo[0] ?? 0)->toBeGreaterThanOrEqual(300)
        ->and($imageInfo[1] ?? 0)->toBeGreaterThanOrEqual(300);
});

test('đặt hàng COD lưu unpaid và trang thành công hiển thị hướng dẫn COD không hiện QR', function () {
    ['user' => $user, 'address' => $address] = customerWithCart([
        [100000, 10, 2],
        [50000, 5, 1],
    ]);

    $response = $this->actingAs($user)->post(route('orders.store'), [
        'address_id' => $address->id,
        'payment_method' => Order::PAYMENT_COD,
        'checkout_token' => 'cod-flow-token',
    ]);

    $order = Order::query()->sole();

    expect($order->payment_method)->toBe(Order::PAYMENT_COD)
        ->and($order->payment_status)->toBe(Order::PAYMENT_STATUS_UNPAID)
        ->and($order->status)->toBe(Order::STATUS_PENDING)
        ->and($order->total)->toBe(280000);

    $response->assertRedirect(route('orders.success', $order));

    $this->actingAs($user)->get(route('orders.success', $order))
        ->assertOk()
        ->assertSee('Đặt hàng thành công')
        ->assertSee($order->code)
        ->assertSee('Hướng dẫn thanh toán khi nhận hàng (COD)')
        ->assertSee('280.000 đ')
        ->assertDontSee('/images/qr-bank.png')
        ->assertDontSee('Hướng dẫn chuyển khoản ngân hàng (Mã QR tĩnh)');
});

test('đặt hàng chuyển khoản QR hiển thị ảnh QR tĩnh, số tiền và nội dung chuyển khoản là mã đơn (TC-DH-10)', function () {
    ['user' => $user, 'address' => $address] = customerWithCart([
        [100000, 10, 2],
        [50000, 5, 1],
    ]);

    $response = $this->actingAs($user)->post(route('orders.store'), [
        'address_id' => $address->id,
        'payment_method' => Order::PAYMENT_BANK_QR,
        'note' => 'Chuyển khoản ngay sau khi đặt',
        'checkout_token' => 'qr-flow-token',
    ]);

    $order = Order::query()->sole();

    expect($order->payment_method)->toBe(Order::PAYMENT_BANK_QR)
        ->and($order->payment_status)->toBe(Order::PAYMENT_STATUS_UNPAID)
        ->and($order->status)->toBe(Order::STATUS_PENDING)
        ->and($order->total)->toBe(280000);

    $response->assertRedirect(route('orders.success', $order));

    $this->actingAs($user)->get(route('orders.success', $order))
        ->assertOk()
        ->assertSee('Đặt hàng thành công')
        ->assertSee('Hướng dẫn chuyển khoản ngân hàng (Mã QR tĩnh)')
        ->assertSee('/images/qr-bank.png')
        ->assertSee((string) config('bookstore.bank_qr.bank_name'))
        ->assertSee((string) config('bookstore.bank_qr.account_number'))
        ->assertSee((string) config('bookstore.bank_qr.account_name'))
        ->assertSee('280.000 đ')
        ->assertSee($order->code)
        ->assertSee('data-copy-field="account_number"', false)
        ->assertSee('data-copy-field="amount"', false)
        ->assertSee('data-copy-field="transfer_content"', false);
});

test('server bỏ qua payment_status, shipping_fee và total giả mạo từ client', function () {
    ['user' => $user, 'address' => $address] = customerWithCart([
        [100000, 10, 2],
        [50000, 5, 1],
    ]);

    $this->actingAs($user)->post(route('orders.store'), [
        'address_id' => $address->id,
        'payment_method' => Order::PAYMENT_BANK_QR,
        'payment_status' => Order::PAYMENT_STATUS_PAID,
        'shipping_fee' => 0,
        'total' => 1,
        'checkout_token' => 'tamper-token',
    ])->assertRedirect();

    $order = Order::query()->sole();

    expect($order->payment_status)->toBe(Order::PAYMENT_STATUS_UNPAID)
        ->and($order->shipping_fee)->toBe(30000)
        ->and($order->total)->toBe(280000);
});

test('component payment-instructions dùng lại được ở chi tiết đơn theo trạng thái đơn QR (TC-DH-11)', function () {
    ['user' => $user, 'address' => $address] = customerWithCart([[120000, 5, 1]]);
    $order = app(OrderService::class)->placeOrder($user, $address->id, Order::PAYMENT_BANK_QR, null, 'reuse-qr-token');

    // Khi còn Chờ xác nhận + Chưa thanh toán: hiển thị lại đầy đủ QR và mã đơn
    $pendingView = $this->blade('<x-orders.payment-instructions :order="$order" />', ['order' => $order]);
    $pendingView->assertSee('/images/qr-bank.png')
        ->assertSee('150.000 đ')
        ->assertSee($order->code);

    // Khi Admin đã xác nhận và đánh dấu Đã thanh toán: ẩn QR, hiện trạng thái Đã thanh toán
    $order->update([
        'status' => Order::STATUS_CONFIRMED,
        'payment_status' => Order::PAYMENT_STATUS_PAID,
    ]);
    $paidView = $this->blade('<x-orders.payment-instructions :order="$order" />', ['order' => $order->fresh()]);
    $paidView->assertDontSee('/images/qr-bank.png')
        ->assertSee('Đã thanh toán')
        ->assertSee('Shop đã xác nhận nhận được chuyển khoản cho đơn hàng này.');

    // Khi đơn bị hủy: ẩn QR, hiện trạng thái Đã hủy
    $order->update([
        'status' => Order::STATUS_CANCELLED,
        'payment_status' => Order::PAYMENT_STATUS_UNPAID,
    ]);
    $cancelledView = $this->blade('<x-orders.payment-instructions :order="$order" />', ['order' => $order->fresh()]);
    $cancelledView->assertDontSee('/images/qr-bank.png')
        ->assertSee('Đã hủy')
        ->assertSee('Đơn hàng đã bị hủy, bạn không cần thực hiện chuyển khoản.');
});

test('component payment-methods hiển thị COD mặc định, QR tĩnh và không thu thập thẻ hay tài khoản khách (NFR-SEC-06)', function () {
    $view = $this->blade('<x-checkout.payment-methods />');

    $view->assertSee('Phương thức thanh toán')
        ->assertSee('Thanh toán khi nhận hàng (COD)')
        ->assertSee('Chuyển khoản ngân hàng (Mã QR tĩnh)')
        ->assertSee('value="cod"', false)
        ->assertSee('value="bank_qr"', false)
        ->assertSee('checked', false)
        ->assertDontSee('card_number')
        ->assertDontSee('cvv')
        ->assertDontSee('customer_bank_account');

    $errorView = $this->withViewErrors([
        'payment_method' => 'Phương thức thanh toán được chọn không hợp lệ.',
    ])->blade('<x-checkout.payment-methods selected="bank_qr" />');

    $errorView->assertSee('Phương thức thanh toán được chọn không hợp lệ.');
});

test('trang đặt hàng thành công thoát mã HTML tránh XSS ở tên sách và ghi chú (NFR-SEC-03)', function () {
    ['user' => $user, 'address' => $address, 'covers' => [$cover]] = customerWithCart([[100000, 5, 1]]);
    $cover->book->update(['title' => '<script>alert("xss")</script>Sách sạch']);

    $order = app(OrderService::class)->placeOrder(
        $user,
        $address->id,
        Order::PAYMENT_BANK_QR,
        '<img src=x onerror=alert(1)>',
        'xss-token',
    );

    $this->actingAs($user)->get(route('orders.success', $order))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;Sách sạch', false)
        ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
        ->assertDontSee('<script>alert("xss")</script>', false)
        ->assertDontSee('<img src=x onerror=alert(1)>', false);
});

test('khách khác không xem được trang thành công và thông tin QR của người khác (NFR-SEC-05)', function () {
    ['user' => $owner, 'address' => $address] = customerWithCart([[100000, 5, 1]]);
    $order = app(OrderService::class)->placeOrder($owner, $address->id, Order::PAYMENT_BANK_QR, null, 'authz-qr-token');

    $otherUser = User::factory()->create();

    $this->actingAs($otherUser)
        ->get(route('orders.success', $order))
        ->assertNotFound()
        ->assertDontSee('/images/qr-bank.png')
        ->assertDontSee($order->code);
});

test('gửi phương thức thanh toán không hợp lệ hoặc rỗng bị chặn và không trừ kho', function (string $invalidMethod) {
    ['user' => $user, 'address' => $address, 'covers' => [$cover]] = customerWithCart([[100000, 5, 2]]);

    $this->actingAs($user)
        ->post(route('orders.store'), [
            'address_id' => $address->id,
            'payment_method' => $invalidMethod,
            'checkout_token' => 'invalid-method-'.$invalidMethod,
        ])
        ->assertSessionHasErrors('payment_method');

    expect(Order::query()->count())->toBe(0)
        ->and($cover->refresh()->stock)->toBe(5);
})->with([
    'vnpay' => ['vnpay'],
    'rỗng' => [''],
]);
