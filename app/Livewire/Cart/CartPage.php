<?php

namespace App\Livewire\Cart;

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
    private const DEFAULT_SHIPPING_FEE = 30000;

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
            $this->notice = 'Sản phẩm không còn trong giỏ hàng.';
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
            $this->notice = 'Sản phẩm không còn trong giỏ hàng.';
            $this->noticeType = 'warning';

            return;
        }

        if ($item['quantity'] <= 1) {
            $this->syncQuantitiesFromCart($cart);
            $this->notice = 'Số lượng sản phẩm tối thiểu là 1.';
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
            $this->notice = 'Đã xóa sản phẩm khỏi giỏ hàng.';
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
        $this->notice = 'Đã xóa toàn bộ sản phẩm trong giỏ hàng.';
        $this->noticeType = 'info';

        $this->dispatch('cart-updated', totalQuantity: 0);
    }

    public function adjustToAvailableStock(int $bookCoverId, CartService $cartService): void
    {
        $cart = $cartService->getCart();
        $item = $this->findCartItem($cart, $bookCoverId);

        if ($item === null) {
            $this->syncQuantitiesFromCart($cart);
            $this->notice = 'Sản phẩm không còn trong giỏ hàng.';
            $this->noticeType = 'warning';

            return;
        }

        if ($item['issue_code'] === CartService::ISSUE_EXCEEDS_STOCK && $item['stock'] > 0) {
            $this->applyQuantityUpdate($bookCoverId, $item['stock'], $cartService);
        }
    }

    public function proceedToCheckout(CartService $cartService): void
    {
        $cart = $cartService->getCart();
        $this->syncQuantitiesFromCart($cart);

        if ($cart['items'] === []) {
            $this->notice = 'Giỏ hàng của bạn đang trống.';
            $this->noticeType = 'warning';

            return;
        }

        if (! $cart['can_checkout']) {
            $this->notice = 'Vui lòng xử lý các sản phẩm không khả dụng hoặc vượt tồn kho trước khi thanh toán.';
            $this->noticeType = 'error';

            return;
        }

        if (Route::has('checkout.index')) {
            $this->redirectRoute('checkout.index');

            return;
        }

        $this->notice = Auth::guest()
            ? 'Vui lòng đăng nhập để chuẩn bị đặt hàng. Chức năng thanh toán sẽ được kích hoạt ở bước tiếp theo.'
            : 'Giỏ hàng đã hợp lệ. Chức năng thanh toán đang được hoàn thiện ở mục 2.2.1/2.2.3.';
        $this->noticeType = 'info';
    }

    public function render(CartService $cartService): View
    {
        /** @var CartSummary $cart */
        $cart = $cartService->getCart();
        $this->syncQuantitiesFromCart($cart);

        return view('livewire.cart.cart-page', [
            'cart' => $cart,
            'shippingFee' => self::DEFAULT_SHIPPING_FEE,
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
