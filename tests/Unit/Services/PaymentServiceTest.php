<?php

use App\Models\Order;
use App\Services\PaymentService;
use Tests\TestCase;

uses(TestCase::class);

test('ảnh mã QR tĩnh tồn tại và là tệp PNG hợp lệ', function () {
    $qrPath = public_path('images/qr-bank.png');

    expect(is_file($qrPath))->toBeTrue();

    $imageInfo = getimagesize($qrPath);

    expect($imageInfo)->toBeArray()
        ->and($imageInfo['mime'] ?? null)->toBe('image/png')
        ->and($imageInfo[0] ?? 0)->toBeGreaterThan(200)
        ->and($imageInfo[1] ?? 0)->toBeGreaterThan(200);
});

test('PaymentService kiểm tra ảnh QR tồn tại trước khi cho phép chuyển khoản QR', function () {
    $service = app(PaymentService::class);

    expect($service->defaultMethod())->toBe(Order::PAYMENT_COD)
        ->and($service->isBankQrAvailable())->toBeTrue()
        ->and($service->allowedMethodCodes())->toBe([Order::PAYMENT_COD, Order::PAYMENT_BANK_QR]);

    $methods = $service->availableMethods();
    expect($methods)->toHaveCount(2)
        ->and($methods[0]['code'])->toBe(Order::PAYMENT_COD)
        ->and($methods[0]['is_default'])->toBeTrue()
        ->and($methods[1]['code'])->toBe(Order::PAYMENT_BANK_QR)
        ->and($methods[1]['is_default'])->toBeFalse();

    config(['bookstore.bank_qr.qr_image_path' => '/images/khong-ton-tai.png']);

    expect($service->isBankQrAvailable())->toBeFalse()
        ->and($service->allowedMethodCodes())->toBe([Order::PAYMENT_COD])
        ->and($service->availableMethods())->toHaveCount(1);
});

test('PaymentService khởi tạo payment_status chưa thanh toán và chặn phương thức sai', function () {
    $service = app(PaymentService::class);

    expect($service->initialPaymentStatus(Order::PAYMENT_COD))->toBe(Order::PAYMENT_STATUS_UNPAID)
        ->and($service->initialPaymentStatus(Order::PAYMENT_BANK_QR))->toBe(Order::PAYMENT_STATUS_UNPAID);

    expect(fn () => $service->initialPaymentStatus('vnpay'))
        ->toThrow(InvalidArgumentException::class);
});

test('PaymentService trả đúng thông tin MB Bank và ẩn QR khi đơn không còn chờ thanh toán', function () {
    $service = app(PaymentService::class);

    $pendingQrOrder = new Order([
        'code' => 'BS2612010001',
        'total' => 280000,
        'payment_method' => Order::PAYMENT_BANK_QR,
        'payment_status' => Order::PAYMENT_STATUS_UNPAID,
        'status' => Order::STATUS_PENDING,
    ]);

    $details = $service->getBankTransferDetails($pendingQrOrder);
    expect($details)->not->toBeNull()
        ->and($details['bank_name'])->toBe('MB Bank')
        ->and($details['account_number'])->toBe('0812942820')
        ->and($details['account_name'])->toBe('NGHIEM MINH KHOI')
        ->and($details['amount'])->toBe(280000)
        ->and($details['amount_formatted'])->toBe('280.000 đ')
        ->and($details['transfer_content'])->toBe('BS2612010001')
        ->and($details['qr_image_url'])->toEndWith('/images/qr-bank.png');

    $summaryPending = $service->getOrderPaymentSummary($pendingQrOrder);
    expect($summaryPending['show_bank_qr'])->toBeTrue()
        ->and($summaryPending['bank_transfer'])->not->toBeNull();

    $codOrder = new Order([
        'code' => 'BS2612010002',
        'total' => 150000,
        'payment_method' => Order::PAYMENT_COD,
        'payment_status' => Order::PAYMENT_STATUS_UNPAID,
        'status' => Order::STATUS_PENDING,
    ]);

    expect($service->getBankTransferDetails($codOrder))->toBeNull();
    $summaryCod = $service->getOrderPaymentSummary($codOrder);
    expect($summaryCod['is_cod'])->toBeTrue()
        ->and($summaryCod['show_bank_qr'])->toBeFalse();

    $paidQrOrder = new Order([
        'code' => 'BS2612010003',
        'total' => 280000,
        'payment_method' => Order::PAYMENT_BANK_QR,
        'payment_status' => Order::PAYMENT_STATUS_PAID,
        'status' => Order::STATUS_CONFIRMED,
    ]);

    $summaryPaid = $service->getOrderPaymentSummary($paidQrOrder);
    expect($summaryPaid['show_bank_qr'])->toBeFalse()
        ->and($summaryPaid['bank_transfer'])->toBeNull();
});
