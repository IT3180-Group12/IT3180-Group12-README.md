<?php

namespace App\Livewire\Cart;

use App\Models\BookCover;
use App\Services\CartService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Component trang Giỏ hàng tương tác cho khách vãng lai và khách hàng đăng nhập.
 *
 * @phpstan-import-type CartSummary from CartService
 * @phpstan-import-type CartItemData from CartService
 */
class CartPage extends Component
{
    /**
     * Số lượng từng dòng biến thể theo book_cover_id đang hiển thị trên giao diện.
     *
     * @var array<int, int|string>
     */
    public array $quantities = [];

    #[Locked]
    public ?string $notice = null;

    #[Locked]
    public string $noticeType = 'info';

    #[Locked]
    public bool $confirmingClear = false;

    public function mount(CartService $cartService): void
    {
        $cart = $cartService->getCart();
        $this->syncQuantitiesFromCart($cart);
    }

    #[On('cart-updated')]
    public function refreshFromEvent(CartService $cartService): void
    {
        $cart = $cartService->getCart();
        $this->syncQuantitiesFromCart($cart);
        $this->confirmingClear = false;
    }

    public function increment(int $bookCoverId, CartService $cartService): void
    {
        $cart = $cartService->getCart();
        $item = $this->findCartItem($cart, $bookCoverId);

        if ($item === null) {
            $this->syncQuantitiesFromCart($cart);
            $this->notice = __('This item is no longer in your cart.');
            $this->noticeType = 'warning';

            return;
        }

        $this->applyQuantityUpdate($bookCoverId, $item['quantity'] + 1, $cartService);
    }

    public function decrement(int $bookCoverId, CartService $cartService): void
    {
        $cart = $cartService->getCart();
        $item = $this->findCartItem($cart, $bookCoverId);

        if ($item === null) {
            $this->syncQuantitiesFromCart($cart);
            $this->notice = __('This item is no longer in your cart.');
            $this->noticeType = 'warning';

            return;
        }

        if ($item['quantity'] <= 1) {
            $this->syncQuantitiesFromCart($cart);
            $this->notice = __('Minimum quantity is 1.');
            $this->noticeType = 'warning';

            return;
        }

        $this->applyQuantityUpdate($bookCoverId, $item['quantity'] - 1, $cartService);
    }

    public function updatedQuantities(mixed $value, string $key): void
    {
        if (! ctype_digit($key)) {
            return;
        }

        $this->updateItemQuantity((int) $key, $value, app(CartService::class));
    }

    public function updateItemQuantity(int $bookCoverId, mixed $rawQuantity, CartService $cartService): void
    {
        $normalized = is_string($rawQuantity) ? trim($rawQuantity) : $rawQuantity;
        $isPositiveInt = (is_int($normalized) && $normalized >= 1)
            || (is_string($normalized) && ctype_digit($normalized) && (int) $normalized >= 1);

        if (! $isPositiveInt) {
            $result = $cartService->updateQuantity($bookCoverId, 0);
            $this->syncQuantitiesFromCart($cartService->getCart());
            $this->notice = $result['message'];
            $this->noticeType = 'warning';

            return;
        }

        $this->applyQuantityUpdate($bookCoverId, (int) $normalized, $cartService);
    }

    public function removeItem(int $bookCoverId, CartService $cartService): void
    {
        $removed = $cartService->removeItem($bookCoverId);
        $cart = $cartService->getCart();
        $this->syncQuantitiesFromCart($cart);
        $this->confirmingClear = false;

        if ($removed) {
            $this->notice = __('Item removed from your cart.');
            $this->noticeType = 'info';
            $this->dispatch('cart-updated', totalQuantity: $cart['total_quantity']);
        }
    }

    public function askClearCart(): void
    {
        $this->confirmingClear = true;
    }

    public function cancelClearCart(): void
    {
        $this->confirmingClear = false;
    }

    public function clearCart(CartService $cartService): void
    {
        $cartService->clear();
        $this->quantities = [];
        $this->confirmingClear = false;
        $this->notice = __('All items have been removed from your cart.');
        $this->noticeType = 'info';

        $this->dispatch('cart-updated', totalQuantity: 0);
    }

    public function adjustToAvailableStock(int $bookCoverId, CartService $cartService): void
    {
        $cart = $cartService->getCart();
        $item = $this->findCartItem($cart, $bookCoverId);

        if ($item === null) {
            $this->syncQuantitiesFromCart($cart);
            $this->notice = __('This item is no longer in your cart.');
            $this->noticeType = 'warning';

            return;
        }

        if ($item['issue_code'] === CartService::ISSUE_EXCEEDS_STOCK && $item['stock'] > 0) {
            $this->applyQuantityUpdate($bookCoverId, $item['stock'], $cartService);
        }
    }

    public function toggleItemSelection(int $bookCoverId, CartService $cartService): void
    {
        $cartService->toggleItemSelection($bookCoverId);
        $this->confirmingClear = false;
    }

    public function toggleSelectAll(CartService $cartService): void
    {
        $cart = $cartService->getCart();
        $selectedCoverIds = $cartService->getSelectedCoverIds();

        $allSelected = $cart['items'] !== [] && count($selectedCoverIds) === count($cart['items']);
        $cartService->setAllSelected(! $allSelected);
        $this->confirmingClear = false;
    }

    public function proceedToCheckout(CartService $cartService): void
    {
        $cart = $cartService->getCart();
        $this->syncQuantitiesFromCart($cart);

        if ($cart['items'] === []) {
            $this->notice = __('Your cart is empty.');
            $this->noticeType = 'warning';

            return;
        }

        $selectedCart = $cartService->getSelectedCart();

        if ($selectedCart['items'] === []) {
            $this->notice = __('Please select at least one item to proceed to checkout.');
            $this->noticeType = 'warning';

            return;
        }

        if (! $selectedCart['can_checkout']) {
            $this->notice = __('Please resolve unavailable or out-of-stock items before checkout.');
            $this->noticeType = 'error';

            return;
        }

        if (Route::has('checkout.index')) {
            $this->redirectRoute('checkout.index');

            return;
        }

        $this->notice = Auth::guest()
            ? __('Please log in to prepare your order. Checkout will be enabled in the next step.')
            : __('Your cart is valid. Checkout is being finalized in task 2.2.1/2.2.3.');
        $this->noticeType = 'info';
    }

    public function render(CartService $cartService): View
    {
        /** @var CartSummary $cart */
        $cart = $cartService->getCart();
        $this->syncQuantitiesFromCart($cart);

        $selectedCoverIds = $cartService->getSelectedCoverIds();
        $selectedCart = $cartService->getSelectedCart();
        $totalItems = count($cart['items']);
        $selectedCount = count($selectedCoverIds);

        return view('livewire.cart.cart-page', [
            'cart' => $cart,
            'selectedCart' => $selectedCart,
            'selectedCoverIds' => $selectedCoverIds,
            'allSelected' => $totalItems > 0 && $selectedCount === $totalItems,
            'someSelected' => $selectedCount > 0 && $selectedCount < $totalItems,
            'shippingFee' => (int) config('bookstore.shipping_fee', 30000),
            // Ngưỡng "Sắp hết hàng" (BR-17) theo cấu hình của Admin, đọc một lần cho cả danh sách
            'lowStockThreshold' => BookCover::lowStockThreshold(),
        ]);
    }

    /**
     * Thực thi cập nhật số lượng thông qua CartService, đồng bộ state và phát cart-updated.
     */
    private function applyQuantityUpdate(int $bookCoverId, int $desiredQuantity, CartService $cartService): void
    {
        $result = $cartService->updateQuantity($bookCoverId, $desiredQuantity);
        $cart = $cartService->getCart();
        $this->syncQuantitiesFromCart($cart);
        $this->confirmingClear = false;

        $this->notice = $result['message'];
        $this->noticeType = match ($result['status']) {
            CartService::STATUS_UPDATED, CartService::STATUS_ADDED => 'success',
            CartService::STATUS_ADJUSTED => 'warning',
            default => 'error',
        };

        if ($result['status'] !== CartService::STATUS_REJECTED) {
            $this->dispatch('cart-updated', totalQuantity: $result['total_quantity']);
        }
    }

    /**
     * Tìm dòng sản phẩm tương ứng với biến thể loại bìa trong dữ liệu giỏ hàng.
     *
     * @param  CartSummary  $cart
     * @return CartItemData|null
     */
    private function findCartItem(array $cart, int $bookCoverId): ?array
    {
        foreach ($cart['items'] as $item) {
            if ($item['book_cover_id'] === $bookCoverId) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Đồng bộ ánh xạ số lượng trên form với danh sách mặt hàng hiện tại trong giỏ.
     *
     * @param  CartSummary  $cart
     */
    private function syncQuantitiesFromCart(array $cart): void
    {
        $nextQuantities = [];

        foreach ($cart['items'] as $item) {
            $nextQuantities[$item['book_cover_id']] = $item['quantity'];
        }

        $this->quantities = $nextQuantities;
    }
}
