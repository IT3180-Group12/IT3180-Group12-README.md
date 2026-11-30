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
 *     branch: string,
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

    /**
     * @return list<string>
     */
    public function allowedMethodCodes(): array
    {
        return Order::PAYMENT_METHODS;
    }

    /**
     * @return list<PaymentMethodOption>
     */
    public function availableMethods(): array
    {
        return [
            [
                'code' => Order::PAYMENT_COD,
                'label' => 'Thanh toán khi nhận hàng (COD)',
                'short_label' => 'COD',
                'description' => 'Thanh toán trực tiếp bằng tiền mặt cho nhân viên giao hàng khi nhận sách.',
                'badge' => 'Mặc định',
                'is_default' => true,
                'note' => null,
            ],
            [
                'code' => Order::PAYMENT_BANK_QR,
                'label' => 'Chuyển khoản ngân hàng (Mã QR tĩnh)',
                'short_label' => 'Chuyển khoản QR',
                'description' => 'Quét mã QR ngân hàng của shop sau khi đặt hàng và nhập nội dung chuyển khoản là mã đơn hàng.',
                'badge' => 'Chuyển khoản',
                'is_default' => false,
                'note' => 'Mã QR của shop, số tiền cần chuyển và nội dung chuyển khoản (mã đơn hàng) sẽ hiển thị ngay sau khi bạn bấm Đặt hàng. Shop sẽ xác nhận đơn sau khi nhận được tiền.',
            ],
        ];
    }

    public function initialPaymentStatus(string $paymentMethod): string
    {
        if (! in_array($paymentMethod, Order::PAYMENT_METHODS, true)) {
            throw new InvalidArgumentException('Phương thức thanh toán không hợp lệ.');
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
        if (! $order->isBankQr()) {
            return null;
        }

        $qrPath = ltrim($this->configString('qr_image_path', '/images/qr-bank.png'), '/');
        $amount = $order->total;

        return [
            'bank_name' => $this->configString('bank_name', 'Vietcombank'),
            'account_number' => $this->configString('account_number', '0123456789'),
            'account_name' => $this->configString('account_name', 'BOOKSTORE NHOM 12'),
            'branch' => $this->configString('branch', 'Chi nhánh Hai Bà Trưng - Hà Nội'),
            'qr_image_url' => asset($qrPath),
            'amount' => $amount,
            'amount_formatted' => $this->formatVnd($amount),
            'transfer_content' => $order->code,
            'steps' => [
                'Mở ứng dụng ngân hàng trên điện thoại và chọn tính năng Quét mã QR.',
                'Quét mã QR chuyển khoản tĩnh của BookStore hiển thị bên cạnh.',
                'Nhập chính xác số tiền '.$this->formatVnd($amount).' và nội dung chuyển khoản là mã đơn hàng '.$order->code.'.',
                'Hoàn tất giao dịch và chờ shop đối soát để chuyển đơn sang trạng thái Đã xác nhận.',
            ],
        ];
    }

    /**
     * @return OrderPaymentSummary
     */
    public function getOrderPaymentSummary(Order $order): array
    {
        $showBankQr = $order->shouldShowBankQr();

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
            'show_bank_qr' => $showBankQr,
            'bank_transfer' => $showBankQr ? $this->getBankTransferDetails($order) : null,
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
}
