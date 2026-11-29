<div class="relative">
    <a href="{{ route('cart.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium hover:underline">
        <span>Giỏ hàng</span>
        <span data-cart-badge data-cart-count="{{ $totalQuantity }}">{{ $totalQuantity }}</span>
    </a>
</div>
