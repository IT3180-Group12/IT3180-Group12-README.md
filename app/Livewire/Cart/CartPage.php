<?php

namespace App\Livewire\Cart;

use App\Services\CartService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Locked;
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

    public function render(CartService $cartService): View
    {
        /** @var CartSummary $cart */
        $cart = $cartService->getCart();
        $this->syncQuantitiesFromCart($cart);

        return view('livewire.cart.cart-page', [
            'cart' => $cart,
            'hasCheckoutRoute' => Route::has('checkout.index'),
            'shippingFee' => self::DEFAULT_SHIPPING_FEE,
        ]);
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
