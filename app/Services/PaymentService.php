<?php

namespace App\Services;

use App\Models\Order;
use InvalidArgumentException;

/**
 * Dịch vụ chuẩn hóa thông tin phương thức thanh toán COD và chuyển khoản QR tĩnh (DH-01, DH-02).
 *
 * @phpstan-type PaymentMethodOption array{
 *     code: string,
 *     label: string,
 *     short_label: string,
 *     description: string,
 *     badge: string,
 *     is_default: bool,
 *     note: string|null
 * }
 * @phpstan-type BankTransferDetails array{
 *     bank_name: string,
 *     account_number: string,
 *     account_name: string,
 *     branch: string|null,
 *     qr_image_url: string,
 *     amount: int,
 *     amount_formatted: string,
 *     transfer_content: string,
 *     steps: list<string>
 * }
 * @phpstan-type OrderPaymentSummary array{
 *     method: string,
 *     method_label: string,
 *     status: string,
 *     status_label: string,
 *     order_status: string,
 *     order_status_label: string,
 *     total: int,
 *     total_formatted: string,
 *     is_cod: bool,
 *     is_bank_qr: bool,
 *     show_bank_qr: bool,
 *     bank_transfer: BankTransferDetails|null
 * }
 */
class PaymentService
{
    public function defaultMethod(): string
    {
        return Order::PAYMENT_COD;
    }

    public function qrImageRelativePath(): string
    {
        return ltrim($this->configString('qr_image_path', '/images/qr-bank.png'), '/');
    }

    /**
     * Chỉ cho phép thanh toán QR tĩnh khi tệp ảnh QR thực sự tồn tại trên đĩa.
     */
    public function isBankQrAvailable(): bool
    {
        $path = $this->qrImageRelativePath();

        return $path !== '' && is_file(public_path($path));
    }

    /**
     * @return list<string>
     */
    public function allowedMethodCodes(): array
    {
        if ($this->isBankQrAvailable()) {
            return [Order::PAYMENT_COD, Order::PAYMENT_BANK_QR];
        }

        return [Order::PAYMENT_COD];
    }

    /**
     * @return list<PaymentMethodOption>
     */
    public function availableMethods(): array
    {
        $methods = [
            [
                'code' => Order::PAYMENT_COD,
                'label' => __('Cash on delivery (COD)'),
                'short_label' => 'COD',
                'description' => __('Pay in cash directly to the delivery staff when receiving your books.'),
                'badge' => __('Default'),
                'is_default' => true,
                'note' => null,
            ],
        ];

        if ($this->isBankQrAvailable()) {
            $methods[] = [
                'code' => Order::PAYMENT_BANK_QR,
                'label' => __('Bank transfer (static QR code)'),
                'short_label' => __('QR transfer'),
                'description' => __('Scan the README.md bank QR code after placing your order and enter the order code as transfer content.'),
                'badge' => __('Bank transfer'),
                'is_default' => false,
                'note' => __('The QR code, transfer amount, and transfer content (order code) will appear right after you place your order. The shop will confirm your order once the transfer is received.'),
            ];
        }

        return $methods;
    }

    public function initialPaymentStatus(string $paymentMethod): string
    {
        if (! in_array($paymentMethod, Order::PAYMENT_METHODS, true)) {
            throw new InvalidArgumentException(__('Invalid payment method.'));
        }

        return Order::PAYMENT_STATUS_UNPAID;
    }

    public function formatVnd(int $amount): string
    {
        return number_format($amount, 0, ',', '.').' đ';
    }

    /**
     * @return BankTransferDetails|null
     */
    public function getBankTransferDetails(Order $order): ?array
    {
        if (! $order->isBankQr() || ! $this->isBankQrAvailable()) {
            return null;
        }

        $qrPath = $this->qrImageRelativePath();
        $amount = $order->total;
        $branch = $this->configOptionalString('branch');

        return [
            'bank_name' => $this->configString('bank_name', 'MB Bank'),
            'account_number' => $this->configString('account_number', '0812942820'),
            'account_name' => $this->configString('account_name', 'NGHIEM MINH KHOI'),
            'branch' => $branch,
            'qr_image_url' => asset($qrPath),
            'amount' => $amount,
            'amount_formatted' => $this->formatVnd($amount),
            'transfer_content' => $order->code,
            'steps' => [
                __('Open your banking app on your phone and select Scan QR code.'),
                __('Scan the README.md static bank transfer QR code displayed alongside.'),
                __('Enter the exact amount :amount and transfer content as order code :code.', [
                    'amount' => $this->formatVnd($amount),
                    'code' => $order->code,
                ]),
                __('Complete the transaction and wait for the shop to verify and confirm your order.'),
            ],
        ];
    }

    /**
     * @return OrderPaymentSummary
     */
    public function getOrderPaymentSummary(Order $order): array
    {
        $bankTransfer = $order->shouldShowBankQr()
            ? $this->getBankTransferDetails($order)
            : null;

        return [
            'method' => $order->payment_method,
            'method_label' => $order->paymentMethodLabel(),
            'status' => $order->payment_status,
            'status_label' => $order->paymentStatusLabel(),
            'order_status' => $order->status,
            'order_status_label' => $order->statusLabel(),
            'total' => $order->total,
            'total_formatted' => $this->formatVnd($order->total),
            'is_cod' => $order->isCod(),
            'is_bank_qr' => $order->isBankQr(),
            'show_bank_qr' => $bankTransfer !== null,
            'bank_transfer' => $bankTransfer,
        ];
    }

    private function configString(string $key, string $default): string
    {
        $value = config('bookstore.bank_qr.'.$key);

        if (! is_string($value) || trim($value) === '') {
            return $default;
        }

        return trim($value);
    }

    private function configOptionalString(string $key): ?string
    {
        $value = config('bookstore.bank_qr.'.$key);

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }
}
