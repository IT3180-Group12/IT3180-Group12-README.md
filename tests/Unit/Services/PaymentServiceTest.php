<?php

use App\Models\Order;
use App\Services\PaymentService;
use Tests\TestCase;

uses(TestCase::class);

test('availableMethods trả về COD mặc định và chuyển khoản QR tĩnh', function () {
    $service = app(PaymentService::class);

    $methods = $service->availableMethods();

    expect($service->defaultMethod())->toBe(Order::PAYMENT_COD)
        ->and($service->allowedMethodCodes())->toBe([Order::PAYMENT_COD, Order::PAYMENT_BANK_QR])
        ->and($methods)->toHaveCount(2)
        ->and($methods[0]['code'])->toBe(Order::PAYMENT_COD)
        ->and($methods[0]['is_default'])->toBeTrue()
        ->and($methods[1]['code'])->toBe(Order::PAYMENT_BANK_QR)
        ->and($methods[1]['is_default'])->toBeFalse()
        ->and($methods[1]['note'])->not->toBeNull();
});

test('initialPaymentStatus trả về unpaid cho phương thức hợp lệ và từ chối phương thức lạ', function () {
    $service = app(PaymentService::class);

    expect($service->initialPaymentStatus(Order::PAYMENT_COD))->toBe(Order::PAYMENT_STATUS_UNPAID)
        ->and($service->initialPaymentStatus(Order::PAYMENT_BANK_QR))->toBe(Order::PAYMENT_STATUS_UNPAID);

    expect(fn () => $service->initialPaymentStatus('vnpay'))
        ->toThrow(InvalidArgumentException::class, 'Phương thức thanh toán không hợp lệ.');
});

test('getBankTransferDetails trả về null với COD và đủ thông tin QR với bank_qr', function () {
    $service = app(PaymentService::class);

    $codOrder = new Order([
        'code' => 'BS2612010001',
        'total' => 280000,
        'payment_method' => Order::PAYMENT_COD,
        'payment_status' => Order::PAYMENT_STATUS_UNPAID,
        'status' => Order::STATUS_PENDING,
    ]);

    expect($service->getBankTransferDetails($codOrder))->toBeNull();

    $qrOrder = new Order([
        'code' => 'BS2612010002',
        'total' => 280000,
        'payment_method' => Order::PAYMENT_BANK_QR,
        'payment_status' => Order::PAYMENT_STATUS_UNPAID,
        'status' => Order::STATUS_PENDING,
    ]);

    $details = $service->getBankTransferDetails($qrOrder);

    expect($details)->not->toBeNull()
        ->and($details['bank_name'])->toBe((string) config('bookstore.bank_qr.bank_name'))
        ->and($details['account_number'])->toBe((string) config('bookstore.bank_qr.account_number'))
        ->and($details['account_name'])->toBe((string) config('bookstore.bank_qr.account_name'))
        ->and($details['qr_image_url'])->toContain('/images/qr-bank.png')
        ->and($details['amount'])->toBe(280000)
        ->and($details['amount_formatted'])->toBe('280.000 đ')
        ->and($details['transfer_content'])->toBe('BS2612010002')
        ->and($details['steps'])->toHaveCount(4);
});

test('getOrderPaymentSummary chỉ bật show_bank_qr khi đơn QR đang pending và unpaid', function () {
    $service = app(PaymentService::class);

    $pendingQr = new Order([
        'code' => 'BS2612010010',
        'total' => 150000,
        'payment_method' => Order::PAYMENT_BANK_QR,
        'payment_status' => Order::PAYMENT_STATUS_UNPAID,
        'status' => Order::STATUS_PENDING,
    ]);
    $pendingSummary = $service->getOrderPaymentSummary($pendingQr);

    expect($pendingSummary['show_bank_qr'])->toBeTrue()
        ->and($pendingSummary['bank_transfer'])->not->toBeNull()
        ->and($pendingSummary['bank_transfer']['transfer_content'])->toBe('BS2612010010');

    $codOrder = new Order([
        'code' => 'BS2612010011',
        'total' => 150000,
        'payment_method' => Order::PAYMENT_COD,
        'payment_status' => Order::PAYMENT_STATUS_UNPAID,
        'status' => Order::STATUS_PENDING,
    ]);
    $codSummary = $service->getOrderPaymentSummary($codOrder);

    expect($codSummary['show_bank_qr'])->toBeFalse()
        ->and($codSummary['is_cod'])->toBeTrue()
        ->and($codSummary['bank_transfer'])->toBeNull();

    $paidQr = new Order([
        'code' => 'BS2612010012',
        'total' => 150000,
        'payment_method' => Order::PAYMENT_BANK_QR,
        'payment_status' => Order::PAYMENT_STATUS_PAID,
        'status' => Order::STATUS_CONFIRMED,
    ]);
    $paidSummary = $service->getOrderPaymentSummary($paidQr);

    expect($paidSummary['show_bank_qr'])->toBeFalse()
        ->and($paidSummary['bank_transfer'])->toBeNull()
        ->and($paidSummary['status_label'])->toBe('Đã thanh toán');

    $cancelledQr = new Order([
        'code' => 'BS2612010013',
        'total' => 150000,
        'payment_method' => Order::PAYMENT_BANK_QR,
        'payment_status' => Order::PAYMENT_STATUS_UNPAID,
        'status' => Order::STATUS_CANCELLED,
    ]);
    $cancelledSummary = $service->getOrderPaymentSummary($cancelledQr);

    expect($cancelledSummary['show_bank_qr'])->toBeFalse()
        ->and($cancelledSummary['bank_transfer'])->toBeNull()
        ->and($cancelledSummary['order_status_label'])->toBe('Đã hủy');
});
