<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Lỗi nghiệp vụ khi admin chuyển đơn sang trạng thái không hợp lệ (ví dụ: Hoàn thành → Chờ xác nhận).
 */
class OrderStatusTransitionException extends RuntimeException {}
