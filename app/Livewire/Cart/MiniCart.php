<?php

namespace App\Livewire\Cart;

use App\Services\CartService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Component Mini-cart hiển thị trên thanh điều hướng của storefront.
 *
 * @phpstan-import-type CartSummary from CartService
 * @phpstan-import-type CartItemData from CartService
 */
class MiniCart extends Component
{
    private const PREVIEW_LIMIT = 5;

    #[Locked]
    public int $totalQuantity = 0;

    public function mount(CartService $cartService): void
    {
        $this->totalQuantity = $cartService->getTotalQuantity();
    }

    #[On('cart-updated')]
    public function refreshCart(CartService $cartService): void
    {
        $this->totalQuantity = $cartService->getTotalQuantity();
    }

    public function removeItem(int $bookCoverId, CartService $cartService): void
    {
        $removed = $cartService->removeItem($bookCoverId);
        $this->totalQuantity = $cartService->getTotalQuantity();

        if ($removed) {
            $this->dispatch('cart-updated', totalQuantity: $this->totalQuantity);
        }
    }

    public function render(CartService $cartService): View
    {
        /** @var CartSummary $cart */
        $cart = $cartService->getCart();
        $this->totalQuantity = $cart['total_quantity'];

        /** @var list<CartItemData> $previewItems */
        $previewItems = array_slice($cart['items'], 0, self::PREVIEW_LIMIT);
        $remainingCount = max(0, count($cart['items']) - count($previewItems));

        return view('livewire.cart.mini-cart', [
            'cart' => $cart,
            'previewItems' => $previewItems,
            'remainingCount' => $remainingCount,
            'hasCheckoutRoute' => Route::has('checkout.index'),
        ]);
    }
}
