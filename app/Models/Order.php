<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_SHIPPING = 'shipping';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_COD = 'cod';

    public const PAYMENT_BANK_QR = 'bank_qr';

    public const PAYMENT_STATUS_UNPAID = 'unpaid';

    public const PAYMENT_STATUS_PAID = 'paid';

    public const PAYMENT_STATUS_REFUNDED = 'refunded';

    /** @var list<string> */
    public const PAYMENT_METHODS = [self::PAYMENT_COD, self::PAYMENT_BANK_QR];

    protected $fillable = [
        'code',
        'checkout_token',
        'user_id',
        'recipient_name',
        'phone',
        'shipping_address',
        'subtotal',
        'shipping_fee',
        'total',
        'payment_method',
        'payment_status',
        'status',
        'note',
    ];

    /**
     * Mọi đơn tạo mới đều tự có mã theo BR-10 nếu chưa được gán sẵn.
     */
    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            if (blank($order->code)) {
                $order->code = self::nextCode();
            }
        });
    }

    /**
     * Sinh mã đơn BR-10: BS + yyMMdd (giờ Việt Nam) + số thứ tự 4 chữ số trong ngày.
     * Gọi bên trong transaction để lockForUpdate giữ chỗ, tránh 2 đơn cùng lấy một số.
     */
    public static function nextCode(): string
    {
        $prefix = 'BS'.now('Asia/Ho_Chi_Minh')->format('ymd');

        $lastCode = self::query()
            ->where('code', 'like', $prefix.'%')
            ->orderByDesc('code')
            ->lockForUpdate()
            ->value('code');

        $sequence = is_string($lastCode) ? ((int) substr($lastCode, -4)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Khách chỉ được tự hủy khi đơn còn "Chờ xác nhận" (DH-04).
     */
    public function canBeCancelledByCustomer(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isCod(): bool
    {
        return $this->payment_method === self::PAYMENT_COD;
    }

    public function isBankQr(): bool
    {
        return $this->payment_method === self::PAYMENT_BANK_QR;
    }

    public function isPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_STATUS_PAID;
    }

    /**
     * Hiển thị mã QR chuyển khoản tĩnh khi đơn dùng QR và còn chờ thanh toán/xác nhận (DH-02).
     */
    public function shouldShowBankQr(): bool
    {
        return $this->isBankQr()
            && $this->status === self::STATUS_PENDING
            && $this->payment_status === self::PAYMENT_STATUS_UNPAID;
    }

    public function paymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            self::PAYMENT_BANK_QR => 'Chuyển khoản ngân hàng (Mã QR)',
            default => 'Thanh toán khi nhận hàng (COD)',
        };
    }

    public function paymentStatusLabel(): string
    {
        return match ($this->payment_status) {
            self::PAYMENT_STATUS_PAID => 'Đã thanh toán',
            self::PAYMENT_STATUS_REFUNDED => 'Đã hoàn tiền',
            default => 'Chưa thanh toán',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_CONFIRMED => 'Đã xác nhận',
            self::STATUS_SHIPPING => 'Đang giao',
            self::STATUS_COMPLETED => 'Hoàn thành',
            self::STATUS_CANCELLED => 'Đã hủy',
            default => 'Chờ xác nhận',
        };
    }

    /**
     * Lớp Tailwind cho badge trạng thái đơn hàng, dùng chung cho danh sách và chi tiết.
     */
    public function statusBadgeClasses(): string
    {
        return match ($this->status) {
            self::STATUS_CONFIRMED => 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300',
            self::STATUS_SHIPPING => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300',
            self::STATUS_COMPLETED => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
            self::STATUS_CANCELLED => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
            default => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
        };
    }

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'shipping_fee' => 'integer',
            'total' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
