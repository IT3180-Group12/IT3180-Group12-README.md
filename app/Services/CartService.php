<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCover;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\User;
use BadMethodCallException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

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
        $resolvedUser = $this->resolveUser($user);

        if ($resolvedUser instanceof User) {
            /** @var Cart|null $cart */
            $cart = Cart::query()
                ->where('user_id', $resolvedUser->id)
                ->with('items.bookCover.book.category')
                ->first();

            if (! $cart instanceof Cart) {
                return $this->buildSummary([]);
            }

            $items = [];
            foreach ($cart->items->sortBy('id') as $cartItem) {
                if (! $cartItem->bookCover instanceof BookCover) {
                    continue;
                }

                $items[] = $this->buildCartItemData($cartItem->bookCover, $cartItem->quantity);
            }

            return $this->buildSummary($items);
        }

        $rawItems = $this->readRawSessionCart();

        if ($rawItems === []) {
            return $this->buildSummary([]);
        }

        $covers = BookCover::query()
            ->with('book.category')
            ->whereIn('id', array_keys($rawItems))
            ->get()
            ->keyBy('id');

        $items = [];
        $cleanedItems = [];
        $hasStaleItems = false;

        foreach ($rawItems as $bookCoverId => $quantity) {
            $cover = $covers->get($bookCoverId);

            if (! $cover instanceof BookCover) {
                $hasStaleItems = true;

                continue;
            }

            $cleanedItems[$bookCoverId] = $quantity;
            $items[] = $this->buildCartItemData($cover, $quantity);
        }

        // Loại bỏ các biến thể đã bị xóa khỏi CSDL để session luôn sạch
        if ($hasStaleItems) {
            $this->writeRawSessionCart($cleanedItems);
        }

        return $this->buildSummary($items);
    }

    /**
     * Lấy tổng số lượng cuốn sách đang có trong giỏ để hiển thị trên Mini-cart.
     */
    public function getTotalQuantity(?User $user = null): int
    {
        $resolvedUser = $this->resolveUser($user);

        if ($resolvedUser instanceof User) {
            return (int) CartItem::query()
                ->join('carts', 'carts.id', '=', 'cart_items.cart_id')
                ->where('carts.user_id', $resolvedUser->id)
                ->sum('cart_items.quantity');
        }

        $rawItems = $this->readRawSessionCart();

        if ($rawItems === []) {
            return 0;
        }

        $existingIds = BookCover::query()
            ->whereIn('id', array_keys($rawItems))
            ->pluck('id')
            ->all();

        $existingLookup = [];
        foreach ($existingIds as $existingId) {
            if (is_numeric($existingId)) {
                $existingLookup[(int) $existingId] = true;
            }
        }

        $cleanedItems = [];
        foreach ($rawItems as $bookCoverId => $quantity) {
            if (isset($existingLookup[$bookCoverId])) {
                $cleanedItems[$bookCoverId] = $quantity;
            }
        }

        if (count($cleanedItems) !== count($rawItems)) {
            $this->writeRawSessionCart($cleanedItems);
        }

        return array_sum($cleanedItems);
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

    private function resolveUser(?User $user): ?User
    {
        if ($user instanceof User) {
            return $user;
        }

        $authenticatedUser = Auth::user();

        return $authenticatedUser instanceof User ? $authenticatedUser : null;
    }

    /**
     * @return array<int, int>
     */
    private function readRawSessionCart(): array
    {
        $raw = Session::get(self::SESSION_KEY, []);

        if (! is_array($raw)) {
            return [];
        }

        $items = [];

        foreach ($raw as $rawCoverId => $rawQuantity) {
            if (! is_int($rawCoverId) && ! ctype_digit($rawCoverId)) {
                continue;
            }

            if (! is_int($rawQuantity) && ! (is_string($rawQuantity) && ctype_digit($rawQuantity))) {
                continue;
            }

            $coverId = (int) $rawCoverId;
            $quantity = (int) $rawQuantity;

            if ($coverId <= 0 || $quantity <= 0) {
                continue;
            }

            $items[$coverId] = $quantity;
        }

        return $items;
    }

    /**
     * @param  array<int, int>  $items
     */
    private function writeRawSessionCart(array $items): void
    {
        if ($items === []) {
            Session::forget(self::SESSION_KEY);

            return;
        }

        Session::put(self::SESSION_KEY, $items);
    }

    private function isCoverVisible(BookCover $cover): bool
    {
        $book = $cover->book;

        if (! $book instanceof Book || ! $book->is_active) {
            return false;
        }

        $category = $book->category;

        return $category instanceof Category && $category->is_active;
    }

    /**
     * Tạo dữ liệu chuẩn hóa của một dòng giỏ hàng dựa trên giá và tồn kho mới nhất từ CSDL.
     *
     * @return CartItemData
     */
    private function buildCartItemData(BookCover $cover, int $quantity): array
    {
        $book = $cover->book;
        $isVisible = $this->isCoverVisible($cover);
        $unitPrice = (int) $cover->price;
        $rawStock = (int) $cover->stock;

        if (! $isVisible) {
            $exposedStock = 0;
            $isAvailable = false;
            $canIncrease = false;
            $issueCode = self::ISSUE_BOOK_HIDDEN;
            $issueMessage = 'Sản phẩm hiện không còn kinh doanh. Vui lòng xóa khỏi giỏ hàng.';
        } elseif ($rawStock <= 0) {
            $exposedStock = 0;
            $isAvailable = false;
            $canIncrease = false;
            $issueCode = self::ISSUE_OUT_OF_STOCK;
            $issueMessage = 'Loại bìa này hiện đã hết hàng. Vui lòng xóa khỏi giỏ hàng.';
        } elseif ($quantity > $rawStock) {
            $exposedStock = $rawStock;
            $isAvailable = false;
            $canIncrease = false;
            $issueCode = self::ISSUE_EXCEEDS_STOCK;
            $issueMessage = "Loại bìa này chỉ còn {$rawStock} cuốn. Vui lòng giảm số lượng.";
        } else {
            $exposedStock = $rawStock;
            $isAvailable = true;
            $canIncrease = $quantity < $rawStock;
            $issueCode = null;
            $issueMessage = null;
        }

        return [
            'book_cover_id' => (int) $cover->id,
            'book_id' => (int) $cover->book_id,
            'title' => $book instanceof Book ? $book->title : 'Sách không còn tồn tại',
            'slug' => $book instanceof Book ? $book->slug : '',
            'author' => $book instanceof Book ? $book->author : '',
            'cover_image' => $book instanceof Book ? $book->coverUrl() : asset('images/book-placeholder.svg'),
            'cover_type' => $cover->cover_type,
            'cover_label' => $cover->coverLabel(),
            'unit_price' => $unitPrice,
            'quantity' => $quantity,
            'stock' => $exposedStock,
            'line_total' => $unitPrice * $quantity,
            'is_available' => $isAvailable,
            'can_increase' => $canIncrease,
            'issue_code' => $issueCode,
            'issue_message' => $issueMessage,
        ];
    }

    /**
     * @param  list<CartItemData>  $items
     * @return CartSummary
     */
    private function buildSummary(array $items): array
    {
        $totalQuantity = 0;
        $subtotal = 0;
        $hasIssues = false;

        foreach ($items as $item) {
            $totalQuantity += $item['quantity'];
            $subtotal += $item['line_total'];

            if (! $item['is_available']) {
                $hasIssues = true;
            }
        }

        return [
            'items' => $items,
            'total_quantity' => $totalQuantity,
            'item_count' => count($items),
            'subtotal' => $subtotal,
            'has_issues' => $hasIssues,
            'can_checkout' => $items !== [] && ! $hasIssues,
        ];
    }
}
