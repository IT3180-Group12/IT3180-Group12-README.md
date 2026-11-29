<?php

namespace App\Livewire\Cart;

use App\Services\CartService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Component Mini-cart trên thanh điều hướng storefront.
 *
 * @phpstan-import-type CartSummary from CartService
 * @phpstan-import-type CartItemData from CartService
 */
class MiniCart extends Component
{
    #[Locked]
    public int $totalQuantity = 0;

    public function mount(CartService $cartService): void
    {
        $this->totalQuantity = $cartService->getTotalQuantity();
    }

    public function render(CartService $cartService): View
    {
        /** @var CartSummary $cart */
        $cart = $cartService->getCart();
        $this->totalQuantity = $cart['total_quantity'];

        return view('livewire.cart.mini-cart', [
            'cart' => $cart,
        ]);
    }
}
