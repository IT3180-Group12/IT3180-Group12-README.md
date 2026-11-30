<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Lỗi nghiệp vụ khi hủy đơn (đơn đã được xác nhận, đã hủy trước đó...).
 */
class OrderCancellationException extends RuntimeException {}
