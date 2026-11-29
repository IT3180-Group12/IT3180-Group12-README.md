<?php

namespace App\Livewire\Cart;

use App\Services\CartService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Component trang Giỏ hàng tương tác cho khách vãng lai và khách hàng đăng nhập.
 *
 * @phpstan-import-type CartSummary from CartService
 * @phpstan-import-type CartItemData from CartService
 */
class CartPage extends Component
{
    public function render(CartService $cartService): View
    {
        /** @var CartSummary $cart */
        $cart = $cartService->getCart();

        return view('livewire.cart.cart-page', [
            'cart' => $cart,
        ]);
    }
}
