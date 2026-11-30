<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Lỗi nghiệp vụ khi đặt hàng (giỏ trống, thiếu hàng, sách bị ẩn, địa chỉ sai...).
 * Mang theo danh sách vấn đề cụ thể để báo rõ cho khách sách nào cần chỉnh.
 */
class OrderPlacementException extends RuntimeException
{
    /**
     * @param  list<string>  $problems
     */
    public function __construct(string $message, public readonly array $problems = [])
    {
        parent::__construct($message);
    }
}
