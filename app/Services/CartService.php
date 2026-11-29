<?php

namespace App\Services;

use App\Models\User;
use BadMethodCallException;

/**
 * Dịch vụ quản lý giỏ hàng thống nhất cho khách vãng lai (Session) và khách hàng đăng nhập (DB).
 *
 * @phpstan-type CartItemData array{
 *     book_cover_id: int,
 *     book_id: int,
 *     title: string,
 *     slug: string,
 *     author: string,
 *     cover_image: string,
 *     cover_type: string,
 *     cover_label: string,
 *     unit_price: int,
 *     quantity: int,
 *     stock: int,
 *     line_total: int,
 *     is_available: bool,
 *     can_increase: bool,
 *     issue_code: string|null,
 *     issue_message: string|null
 * }
 * @phpstan-type CartSummary array{
 *     items: list<CartItemData>,
 *     total_quantity: int,
 *     item_count: int,
 *     subtotal: int,
 *     has_issues: bool,
 *     can_checkout: bool
 * }
 * @phpstan-type CartMutationResult array{
 *     status: 'added'|'updated'|'adjusted'|'rejected',
 *     quantity: int,
 *     total_quantity: int,
 *     message: string
 * }
 * @phpstan-type CartMergeResult array{
 *     merged_items: int,
 *     adjusted_items: int,
 *     skipped_items: int,
 *     total_quantity: int
 * }
 */
class CartService
{
    public const SESSION_KEY = 'bookstore.cart.items';

    public const STATUS_ADDED = 'added';

    public const STATUS_UPDATED = 'updated';

    public const STATUS_ADJUSTED = 'adjusted';

    public const STATUS_REJECTED = 'rejected';

    public const ISSUE_BOOK_HIDDEN = 'book_hidden';

    public const ISSUE_OUT_OF_STOCK = 'out_of_stock';

    public const ISSUE_EXCEEDS_STOCK = 'exceeds_stock';

    /**
     * Lấy toàn bộ thông tin giỏ hàng theo giá và tồn kho hiện tại trong CSDL.
     *
     * @return CartSummary
     */
    public function getCart(?User $user = null): array
    {
        throw new BadMethodCallException('Chưa triển khai.');
    }

    /**
     * Lấy tổng số lượng cuốn sách đang có trong giỏ để hiển thị trên Mini-cart.
     */
    public function getTotalQuantity(?User $user = null): int
    {
        throw new BadMethodCallException('Chưa triển khai.');
    }

    /**
     * Thêm một biến thể loại bìa vào giỏ hàng, cộng dồn và giới hạn theo tồn kho.
     *
     * @return CartMutationResult
     */
    public function addItem(int $bookCoverId, int $quantity = 1, ?User $user = null): array
    {
        throw new BadMethodCallException('Chưa triển khai.');
    }

    /**
     * Cập nhật số lượng của một biến thể loại bìa đang có trong giỏ hàng.
     *
     * @return CartMutationResult
     */
    public function updateQuantity(int $bookCoverId, int $quantity, ?User $user = null): array
    {
        throw new BadMethodCallException('Chưa triển khai.');
    }

    /**
     * Xóa một biến thể loại bìa khỏi giỏ hàng.
     */
    public function removeItem(int $bookCoverId, ?User $user = null): bool
    {
        throw new BadMethodCallException('Chưa triển khai.');
    }

    /**
     * Làm trống toàn bộ giỏ hàng hiện tại.
     */
    public function clear(?User $user = null): void
    {
        throw new BadMethodCallException('Chưa triển khai.');
    }

    /**
     * Gộp giỏ hàng từ phiên trình duyệt vào giỏ tài khoản khi khách đăng nhập hoặc đăng ký.
     *
     * @return CartMergeResult
     */
    public function mergeSessionCartToUser(User $user): array
    {
        throw new BadMethodCallException('Chưa triển khai.');
    }
}
