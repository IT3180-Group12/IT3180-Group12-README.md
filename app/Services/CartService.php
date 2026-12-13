<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCover;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

    public const UNSELECTED_SESSION_KEY = 'bookstore.cart.unselected';

    public const BUY_NOW_COVER_SESSION_KEY = 'bookstore.cart.buy_now_cover_id';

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
        $resolvedUser = $this->resolveUser($user);
        // Admin không được mua hàng (chặn cả khi gọi thẳng qua Livewire)
        if ($resolvedUser?->isAdmin()) {
            return $this->rejectedResult(0, $resolvedUser, __('Admin accounts cannot purchase books.'));
        }

        if ($quantity < 1) {
            return $this->rejectedResult(0, $resolvedUser, __('Quantity to add must be at least 1.'));
        }

        if ($resolvedUser instanceof User) {
            return DB::transaction(function () use ($resolvedUser, $bookCoverId, $quantity): array {
                /** @var BookCover|null $cover */
                $cover = BookCover::query()
                    ->with('book.category')
                    ->whereKey($bookCoverId)
                    ->lockForUpdate()
                    ->first();

                if (! $cover instanceof BookCover) {
                    return $this->rejectedResult(0, $resolvedUser, __('Cover type does not exist.'));
                }

                $availability = $this->checkCoverStockForCart($cover, false);
                if (! $availability['ok']) {
                    return $this->rejectedResult(0, $resolvedUser, $availability['message']);
                }

                $cart = Cart::query()->firstOrCreate(['user_id' => $resolvedUser->id]);

                /** @var CartItem|null $existingItem */
                $existingItem = CartItem::query()
                    ->where('cart_id', $cart->id)
                    ->where('book_cover_id', $cover->id)
                    ->lockForUpdate()
                    ->first();

                $currentQty = $existingItem instanceof CartItem ? $existingItem->quantity : 0;
                $plan = $this->resolveAdditionPlan($currentQty, $quantity, $availability['stock']);

                if ($plan['should_persist']) {
                    if ($existingItem instanceof CartItem) {
                        $existingItem->quantity = $plan['next_quantity'];
                        $existingItem->save();
                    } else {
                        CartItem::query()->create([
                            'cart_id' => $cart->id,
                            'book_id' => $cover->book_id,
                            'book_cover_id' => $cover->id,
                            'quantity' => $plan['next_quantity'],
                        ]);
                    }
                }

                $this->markCoverSelected($cover->id);
                Session::forget(self::BUY_NOW_COVER_SESSION_KEY);

                return [
                    'status' => $plan['status'],
                    'quantity' => $plan['next_quantity'],
                    'total_quantity' => $this->getTotalQuantity($resolvedUser),
                    'message' => $plan['message'],
                ];
            });
        }

        /** @var BookCover|null $cover */
        $cover = BookCover::query()
            ->with('book.category')
            ->find($bookCoverId);

        if (! $cover instanceof BookCover) {
            return $this->rejectedResult(0, null, __('Cover type does not exist.'));
        }

        $availability = $this->checkCoverStockForCart($cover, false);
        if (! $availability['ok']) {
            return $this->rejectedResult(0, null, $availability['message']);
        }

        $rawItems = $this->readRawSessionCart();
        $currentQty = $rawItems[$bookCoverId] ?? 0;
        $plan = $this->resolveAdditionPlan($currentQty, $quantity, $availability['stock']);

        if ($plan['should_persist']) {
            $rawItems[$bookCoverId] = $plan['next_quantity'];
            $this->writeRawSessionCart($rawItems);
        }

        $this->markCoverSelected($bookCoverId);
        Session::forget(self::BUY_NOW_COVER_SESSION_KEY);

        return [
            'status' => $plan['status'],
            'quantity' => $plan['next_quantity'],
            'total_quantity' => $this->getTotalQuantity(null),
            'message' => $plan['message'],
        ];
    }

    /**
     * Cập nhật số lượng của một biến thể loại bìa đang có trong giỏ hàng.
     *
     * @return CartMutationResult
     */
    public function updateQuantity(int $bookCoverId, int $quantity, ?User $user = null): array
    {
        $resolvedUser = $this->resolveUser($user);

        if ($quantity < 1) {
            return $this->rejectedResult(
                $this->resolveCurrentItemQuantity($bookCoverId, $resolvedUser),
                $resolvedUser,
                __('Item quantity must be at least 1.')
            );
        }

        if ($resolvedUser instanceof User) {
            return DB::transaction(function () use ($resolvedUser, $bookCoverId, $quantity): array {
                /** @var Cart|null $cart */
                $cart = Cart::query()
                    ->where('user_id', $resolvedUser->id)
                    ->first();

                if (! $cart instanceof Cart) {
                    return $this->rejectedResult(0, $resolvedUser, __('Item is not in your cart.'));
                }

                // Khóa biến thể trước khi khóa dòng giỏ hàng để thống nhất thứ tự khóa
                /** @var BookCover|null $cover */
                $cover = BookCover::query()
                    ->with('book.category')
                    ->whereKey($bookCoverId)
                    ->lockForUpdate()
                    ->first();

                /** @var CartItem|null $existingItem */
                $existingItem = CartItem::query()
                    ->where('cart_id', $cart->id)
                    ->where('book_cover_id', $bookCoverId)
                    ->lockForUpdate()
                    ->first();

                if (! $existingItem instanceof CartItem) {
                    return $this->rejectedResult(0, $resolvedUser, __('Item is not in your cart.'));
                }

                $currentQty = $existingItem->quantity;

                if (! $cover instanceof BookCover) {
                    return $this->rejectedResult($currentQty, $resolvedUser, __('This product is currently unavailable. Please remove it from your cart.'));
                }

                $availability = $this->checkCoverStockForCart($cover, true);
                if (! $availability['ok']) {
                    return $this->rejectedResult($currentQty, $resolvedUser, $availability['message']);
                }

                $plan = $this->resolveUpdatePlan($quantity, $availability['stock']);
                $existingItem->quantity = $plan['next_quantity'];
                $existingItem->save();

                return [
                    'status' => $plan['status'],
                    'quantity' => $plan['next_quantity'],
                    'total_quantity' => $this->getTotalQuantity($resolvedUser),
                    'message' => $plan['message'],
                ];
            });
        }

        $rawItems = $this->readRawSessionCart();

        if (! isset($rawItems[$bookCoverId])) {
            return $this->rejectedResult(0, null, __('Item is not in your cart.'));
        }

        $currentQty = $rawItems[$bookCoverId];

        /** @var BookCover|null $cover */
        $cover = BookCover::query()
            ->with('book.category')
            ->find($bookCoverId);

        if (! $cover instanceof BookCover) {
            unset($rawItems[$bookCoverId]);
            $this->writeRawSessionCart($rawItems);

            return $this->rejectedResult(0, null, __('Cover type no longer exists.'));
        }

        $availability = $this->checkCoverStockForCart($cover, true);
        if (! $availability['ok']) {
            return $this->rejectedResult($currentQty, null, $availability['message']);
        }

        $plan = $this->resolveUpdatePlan($quantity, $availability['stock']);
        $rawItems[$bookCoverId] = $plan['next_quantity'];
        $this->writeRawSessionCart($rawItems);

        return [
            'status' => $plan['status'],
            'quantity' => $plan['next_quantity'],
            'total_quantity' => $this->getTotalQuantity(null),
            'message' => $plan['message'],
        ];
    }

    /**
     * Xóa một biến thể loại bìa khỏi giỏ hàng.
     */
    public function removeItem(int $bookCoverId, ?User $user = null): bool
    {
        $resolvedUser = $this->resolveUser($user);

        if ($resolvedUser instanceof User) {
            return DB::transaction(function () use ($resolvedUser, $bookCoverId): bool {
                /** @var Cart|null $cart */
                $cart = Cart::query()
                    ->where('user_id', $resolvedUser->id)
                    ->first();

                if (! $cart instanceof Cart) {
                    return false;
                }

                $deleted = CartItem::query()
                    ->where('cart_id', $cart->id)
                    ->where('book_cover_id', $bookCoverId)
                    ->delete();

                if ($deleted > 0) {
                    $this->markCoverSelected($bookCoverId);
                    Session::forget(self::BUY_NOW_COVER_SESSION_KEY);
                }

                return $deleted > 0;
            });
        }

        $rawItems = $this->readRawSessionCart();

        if (! isset($rawItems[$bookCoverId])) {
            return false;
        }

        unset($rawItems[$bookCoverId]);
        $this->writeRawSessionCart($rawItems);
        $this->markCoverSelected($bookCoverId);
        Session::forget(self::BUY_NOW_COVER_SESSION_KEY);

        return true;
    }

    /**
     * Làm trống toàn bộ giỏ hàng hiện tại.
     */
    public function clear(?User $user = null): void
    {
        $resolvedUser = $this->resolveUser($user);

        if ($resolvedUser instanceof User) {
            DB::transaction(function () use ($resolvedUser): void {
                /** @var Cart|null $cart */
                $cart = Cart::query()
                    ->where('user_id', $resolvedUser->id)
                    ->first();

                if ($cart instanceof Cart) {
                    $cart->items()->delete();
                }
            });

            Session::forget(self::UNSELECTED_SESSION_KEY);
            Session::forget(self::BUY_NOW_COVER_SESSION_KEY);

            return;
        }

        Session::forget(self::SESSION_KEY);
        Session::forget(self::UNSELECTED_SESSION_KEY);
        Session::forget(self::BUY_NOW_COVER_SESSION_KEY);
    }

    /**
     * Lấy danh sách book_cover_id đang bị bỏ chọn thanh toán trong phiên hiện tại.
     *
     * @return list<int>
     */
    public function getUnselectedCoverIds(): array
    {
        $raw = Session::get(self::UNSELECTED_SESSION_KEY, []);

        if (! is_array($raw)) {
            return [];
        }

        $ids = [];
        foreach ($raw as $value) {
            if (is_int($value) || (is_string($value) && ctype_digit($value))) {
                $id = (int) $value;
                if ($id > 0 && ! in_array($id, $ids, true)) {
                    $ids[] = $id;
                }
            }
        }

        return $ids;
    }

    /**
     * Kiểm tra một biến thể có đang được tick chọn để thanh toán hay không.
     */
    public function isCoverSelected(int $bookCoverId): bool
    {
        return ! in_array($bookCoverId, $this->getUnselectedCoverIds(), true);
    }

    /**
     * Bật/tắt trạng thái chọn thanh toán cho một dòng trong giỏ hàng.
     */
    public function toggleItemSelection(int $bookCoverId, ?User $user = null): void
    {
        $cart = $this->getCart($user);
        $cartCoverIds = array_map(fn (array $item): int => $item['book_cover_id'], $cart['items']);

        if (! in_array($bookCoverId, $cartCoverIds, true)) {
            $this->pruneUnselectedForCoverIds($cartCoverIds);

            return;
        }

        $unselected = $this->pruneAndFilterIds($this->getUnselectedCoverIds(), $cartCoverIds);

        if (in_array($bookCoverId, $unselected, true)) {
            $unselected = array_values(array_filter(
                $unselected,
                fn (int $id): bool => $id !== $bookCoverId,
            ));
        } else {
            $unselected[] = $bookCoverId;
        }

        $this->writeUnselectedCoverIds($unselected);
        Session::forget(self::BUY_NOW_COVER_SESSION_KEY);
    }

    /**
     * Chỉ giữ duy nhất một biến thể được tick chọn thanh toán (dùng cho luồng Mua ngay).
     */
    public function selectOnlyCover(int $bookCoverId, ?User $user = null): void
    {
        $cart = $this->getCart($user);
        $cartCoverIds = array_map(fn (array $item): int => $item['book_cover_id'], $cart['items']);

        if (! in_array($bookCoverId, $cartCoverIds, true)) {
            $this->pruneUnselectedForCoverIds($cartCoverIds);
            Session::forget(self::BUY_NOW_COVER_SESSION_KEY);

            return;
        }

        $unselected = array_values(array_filter(
            $cartCoverIds,
            fn (int $id): bool => $id !== $bookCoverId,
        ));

        $this->writeUnselectedCoverIds($unselected);

        if (! $this->resolveUser($user) instanceof User) {
            Session::put(self::BUY_NOW_COVER_SESSION_KEY, $bookCoverId);
        } else {
            Session::forget(self::BUY_NOW_COVER_SESSION_KEY);
        }
    }

    /**
     * Chọn tất cả hoặc bỏ chọn tất cả các dòng hiện có trong giỏ hàng.
     */
    public function setAllSelected(bool $selected, ?User $user = null): void
    {
        Session::forget(self::BUY_NOW_COVER_SESSION_KEY);

        if ($selected) {
            Session::forget(self::UNSELECTED_SESSION_KEY);

            return;
        }

        $cart = $this->getCart($user);
        $cartCoverIds = array_map(
            fn (array $item): int => $item['book_cover_id'],
            $cart['items'],
        );

        $this->writeUnselectedCoverIds($cartCoverIds);
    }

    /**
     * Lấy danh sách book_cover_id đang được chọn để thanh toán.
     *
     * @return list<int>
     */
    public function getSelectedCoverIds(?User $user = null): array
    {
        $cart = $this->getCart($user);
        $unselected = $this->getUnselectedCoverIds();
        $selected = [];

        foreach ($cart['items'] as $item) {
            if (! in_array($item['book_cover_id'], $unselected, true)) {
                $selected[] = $item['book_cover_id'];
            }
        }

        return $selected;
    }

    /**
     * Tính tóm tắt giỏ hàng chỉ dựa trên các sản phẩm được tick chọn thanh toán.
     *
     * @return CartSummary
     */
    public function getSelectedCart(?User $user = null): array
    {
        $cart = $this->getCart($user);
        $unselected = $this->getUnselectedCoverIds();
        $selectedItems = [];

        foreach ($cart['items'] as $item) {
            if (! in_array($item['book_cover_id'], $unselected, true)) {
                $selectedItems[] = $item;
            }
        }

        return $this->buildSummary($selectedItems);
    }

    /**
     * Dọn dẹp danh sách bỏ chọn chỉ giữ lại những biến thể còn nằm trong giỏ hiện tại.
     */
    public function pruneSelection(?User $user = null): void
    {
        $cart = $this->getCart($user);
        $cartCoverIds = array_map(fn (array $item): int => $item['book_cover_id'], $cart['items']);
        $this->pruneUnselectedForCoverIds($cartCoverIds);
    }

    /**
     * @param  list<int>  $cartCoverIds
     */
    private function pruneUnselectedForCoverIds(array $cartCoverIds): void
    {
        $current = $this->getUnselectedCoverIds();

        if ($current === []) {
            return;
        }

        $this->writeUnselectedCoverIds($this->pruneAndFilterIds($current, $cartCoverIds));
    }

    /**
     * @param  list<int>  $unselected
     * @param  list<int>  $cartCoverIds
     * @return list<int>
     */
    private function pruneAndFilterIds(array $unselected, array $cartCoverIds): array
    {
        return array_values(array_filter(
            $unselected,
            fn (int $id): bool => in_array($id, $cartCoverIds, true),
        ));
    }

    private function markCoverSelected(int $bookCoverId): void
    {
        $unselected = $this->getUnselectedCoverIds();

        if (! in_array($bookCoverId, $unselected, true)) {
            return;
        }

        $next = array_values(array_filter(
            $unselected,
            fn (int $id): bool => $id !== $bookCoverId,
        ));

        $this->writeUnselectedCoverIds($next);
    }

    /**
     * @param  list<int>  $ids
     */
    private function writeUnselectedCoverIds(array $ids): void
    {
        if ($ids === []) {
            Session::forget(self::UNSELECTED_SESSION_KEY);

            return;
        }

        Session::put(self::UNSELECTED_SESSION_KEY, $ids);
    }

    /**
     * Gộp giỏ hàng từ phiên trình duyệt vào giỏ tài khoản khi khách đăng nhập hoặc đăng ký.
     *
     * @return CartMergeResult
     */
    public function mergeSessionCartToUser(User $user): array
    {
        $rawBuyNowCoverId = Session::pull(self::BUY_NOW_COVER_SESSION_KEY);
        $buyNowCoverId = (is_int($rawBuyNowCoverId) || (is_string($rawBuyNowCoverId) && ctype_digit($rawBuyNowCoverId)))
            ? (int) $rawBuyNowCoverId
            : null;

        $sessionItems = $this->readRawSessionCart();

        if ($sessionItems === []) {
            return [
                'merged_items' => 0,
                'adjusted_items' => 0,
                'skipped_items' => 0,
                'total_quantity' => $this->getTotalQuantity($user),
            ];
        }

        $result = DB::transaction(function () use ($user, $sessionItems): array {
            // Khóa theo thứ tự id tăng dần để hạn chế deadlock khi có nhiều thao tác đồng thời
            $covers = BookCover::query()
                ->with('book.category')
                ->whereIn('id', array_keys($sessionItems))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $hasMergeableCover = false;
            foreach ($sessionItems as $bookCoverId => $sessionQty) {
                $cover = $covers->get($bookCoverId);
                if ($cover instanceof BookCover && $this->isCoverVisible($cover) && $cover->stock > 0) {
                    $hasMergeableCover = true;
                    break;
                }
            }

            if (! $hasMergeableCover) {
                return [
                    'merged_items' => 0,
                    'adjusted_items' => 0,
                    'skipped_items' => count($sessionItems),
                    'total_quantity' => $this->getTotalQuantity($user),
                ];
            }

            $cart = Cart::query()->firstOrCreate(['user_id' => $user->id]);

            $existingItems = CartItem::query()
                ->where('cart_id', $cart->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('book_cover_id');

            $mergedItems = 0;
            $adjustedItems = 0;
            $skippedItems = 0;

            foreach ($sessionItems as $bookCoverId => $sessionQty) {
                $cover = $covers->get($bookCoverId);

                if (! $cover instanceof BookCover || ! $this->isCoverVisible($cover) || $cover->stock <= 0) {
                    $skippedItems++;

                    continue;
                }

                $stock = (int) $cover->stock;
                $existingItem = $existingItems->get($bookCoverId);
                $currentQty = $existingItem instanceof CartItem ? $existingItem->quantity : 0;
                $mergedQty = $currentQty + $sessionQty;
                $finalQty = min($mergedQty, $stock);

                if ($finalQty < $mergedQty) {
                    $adjustedItems++;
                }

                if ($existingItem instanceof CartItem) {
                    if ($existingItem->quantity !== $finalQty) {
                        $existingItem->quantity = $finalQty;
                        $existingItem->save();
                    }
                } else {
                    CartItem::query()->create([
                        'cart_id' => $cart->id,
                        'book_id' => $cover->book_id,
                        'book_cover_id' => $cover->id,
                        'quantity' => $finalQty,
                    ]);
                }

                $mergedItems++;
            }

            return [
                'merged_items' => $mergedItems,
                'adjusted_items' => $adjustedItems,
                'skipped_items' => $skippedItems,
                'total_quantity' => $this->getTotalQuantity($user),
            ];
        });

        // Chỉ xóa key giỏ hàng để giữ nguyên url.intended cho luồng chuyển hướng sau đăng nhập
        Session::forget(self::SESSION_KEY);

        if ($buyNowCoverId !== null && $buyNowCoverId > 0) {
            $cartCoverIds = array_map(
                fn (array $item): int => $item['book_cover_id'],
                $this->getCart($user)['items'],
            );

            if (in_array($buyNowCoverId, $cartCoverIds, true)) {
                $this->selectOnlyCover($buyNowCoverId, $user);
            }
        }

        return $result;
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
     * @return array<int, int<1, max>>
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
            $issueMessage = $this->ensureString(__('This product is currently unavailable for sale. Please remove it from your cart.'));
        } elseif ($rawStock <= 0) {
            $exposedStock = 0;
            $isAvailable = false;
            $canIncrease = false;
            $issueCode = self::ISSUE_OUT_OF_STOCK;
            $issueMessage = $this->ensureString(__('This cover type is currently out of stock. Please remove it from your cart.'));
        } elseif ($quantity > $rawStock) {
            $exposedStock = $rawStock;
            $isAvailable = false;
            $canIncrease = false;
            $issueCode = self::ISSUE_EXCEEDS_STOCK;
            $issueMessage = $this->ensureString(__('Only :stock left for this cover type. Please reduce the quantity.', ['stock' => $rawStock]));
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
            'title' => $book instanceof Book ? $book->title : $this->ensureString(__('Book no longer exists')),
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

            if ($item['is_available']) {
                $subtotal += $item['line_total'];
            } else {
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

    /**
     * @return array{ok: true, stock: int<1, max>}|array{ok: false, message: string}
     */
    private function checkCoverStockForCart(BookCover $cover, bool $inCart): array
    {
        if (! $this->isCoverVisible($cover)) {
            return [
                'ok' => false,
                'message' => $inCart
                    ? __('This product is currently unavailable. Please remove it from your cart.')
                    : __('This product is currently unavailable.'),
            ];
        }

        $stock = (int) $cover->stock;

        if ($stock <= 0) {
            return [
                'ok' => false,
                'message' => $inCart
                    ? __('This cover type is currently out of stock. Please remove it from your cart.')
                    : __('This cover type is currently out of stock.'),
            ];
        }

        return [
            'ok' => true,
            'stock' => $stock,
        ];
    }

    /**
     * @param  int<0, max>  $currentQty
     * @param  int<1, max>  $addedQty
     * @param  int<1, max>  $stock
     * @return array{
     *     status: 'added'|'adjusted'|'rejected',
     *     next_quantity: int<1, max>,
     *     should_persist: bool,
     *     message: string
     * }
     */
    private function resolveAdditionPlan(int $currentQty, int $addedQty, int $stock): array
    {
        if ($currentQty >= $stock) {
            return [
                'status' => self::STATUS_REJECTED,
                'next_quantity' => $stock,
                // Hạ số lượng nếu dữ liệu đang có trong giỏ vượt tồn kho mới theo BR-04
                'should_persist' => $currentQty > $stock,
                'message' => __('You already have the maximum of :stock of this cover type in your cart.', ['stock' => $stock]),
            ];
        }

        $desiredQty = $currentQty + $addedQty;

        if ($desiredQty > $stock) {
            return [
                'status' => self::STATUS_ADJUSTED,
                'next_quantity' => $stock,
                'should_persist' => true,
                'message' => __('Only :stock left for this cover type. Your cart has been updated to the maximum available.', ['stock' => $stock]),
            ];
        }

        return [
            'status' => self::STATUS_ADDED,
            'next_quantity' => $desiredQty,
            'should_persist' => true,
            'message' => __('Book added to your cart.'),
        ];
    }

    /**
     * @param  int<1, max>  $requestedQty
     * @param  int<1, max>  $stock
     * @return array{
     *     status: 'updated'|'adjusted',
     *     next_quantity: int<1, max>,
     *     message: string
     * }
     */
    private function resolveUpdatePlan(int $requestedQty, int $stock): array
    {
        if ($requestedQty > $stock) {
            return [
                'status' => self::STATUS_ADJUSTED,
                'next_quantity' => $stock,
                'message' => __('Only :stock left for this cover type. Quantity has been adjusted.', ['stock' => $stock]),
            ];
        }

        return [
            'status' => self::STATUS_UPDATED,
            'next_quantity' => $requestedQty,
            'message' => __('Item quantity updated.'),
        ];
    }

    /**
     * @param  array<mixed>|string|null  $value
     */
    private function ensureString(array|string|null $value): string
    {
        return is_string($value) ? $value : '';
    }

    /**
     * @return CartMutationResult
     */
    private function rejectedResult(int $quantity, ?User $user, string $message): array
    {
        return [
            'status' => self::STATUS_REJECTED,
            'quantity' => $quantity,
            'total_quantity' => $this->getTotalQuantity($user),
            'message' => $message,
        ];
    }

    private function resolveCurrentItemQuantity(int $bookCoverId, ?User $user): int
    {
        if ($user instanceof User) {
            $rawQuantity = CartItem::query()
                ->join('carts', 'carts.id', '=', 'cart_items.cart_id')
                ->where('carts.user_id', $user->id)
                ->where('cart_items.book_cover_id', $bookCoverId)
                ->value('cart_items.quantity');

            return is_numeric($rawQuantity) ? (int) $rawQuantity : 0;
        }

        $rawItems = $this->readRawSessionCart();

        return $rawItems[$bookCoverId] ?? 0;
    }
}
