@php
    $badgeText = $totalQuantity > 99 ? '99+' : (string) $totalQuantity;
@endphp

<div
    class="relative"
    x-data="{ open: false }"
    x-on:click.outside="open = false"
    x-on:keydown.escape.window="open = false"
>
    <button
        type="button"
        x-on:click="open = ! open"
        x-bind:aria-expanded="open.toString()"
        aria-haspopup="true"
        aria-label="{{ __('Cart (:count items)', ['count' => $totalQuantity]) }}"
        data-cart-badge
        data-cart-count="{{ $totalQuantity }}"
        class="relative inline-flex cursor-pointer items-center gap-2 rounded-full border border-zinc-200 bg-white px-3 py-1.5 text-sm font-medium text-zinc-800 transition hover:border-zinc-400 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:border-zinc-500 dark:hover:bg-zinc-700"
    >
        <svg xmlns="http://www.w3.org/2000/svg" class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.250a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
        </svg>
        <span class="hidden sm:inline">{{ __('Cart') }}</span>
        <span
            class="inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-xs font-semibold leading-none
                {{ $totalQuantity > 0
                    ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                    : 'bg-zinc-200 text-zinc-700 dark:bg-zinc-700 dark:text-zinc-200' }}"
        >
            {{ $badgeText }}
        </span>
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition.opacity.duration.150ms
        style="display: none;"
        class="absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-lg sm:w-96 dark:border-zinc-700 dark:bg-zinc-900"
        role="region"
        aria-label="{{ __('Cart preview') }}"
    >
        <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
            <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Your cart') }}</span>
            <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ trans_choice(':count book|:count books', $cart['total_quantity']) }}</span>
        </div>

        @if ($cart['items'] === [])
            <div class="px-4 py-8 text-center">
                <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ __('Your cart is empty.') }}</p>
                <a
                    href="{{ route('books.index') }}"
                    x-on:click="open = false"
                    class="mt-3 inline-flex items-center rounded-md bg-brand px-4 py-2 text-xs font-medium text-on-brand hover:bg-brand-hover"
                >
                    {{ __('Browse books') }}
                </a>
            </div>
        @else
            <ul class="max-h-80 divide-y divide-zinc-200 overflow-y-auto dark:divide-zinc-800">
                @foreach ($previewItems as $item)
                    @php
                        $coverId = $item['book_cover_id'];
                        $isHidden = $item['issue_code'] === \App\Services\CartService::ISSUE_BOOK_HIDDEN;
                    @endphp
                    <li wire:key="mini-cart-item-{{ $coverId }}" class="flex items-start gap-3 px-4 py-3">
                        <img
                            src="{{ $item['cover_image'] }}"
                            alt="{{ __('Cover of :title', ['title' => $item['title']]) }}"
                            class="h-14 w-11 shrink-0 rounded border border-zinc-200 object-cover dark:border-zinc-700"
                        >

                        <div class="min-w-0 flex-1">
                            @if (! $isHidden && filled($item['slug']))
                                <a
                                    href="{{ route('books.show', $item['slug']) }}"
                                    x-on:click="open = false"
                                    class="line-clamp-2 text-sm font-medium text-zinc-900 hover:underline dark:text-zinc-100"
                                >
                                    {{ $item['title'] }}
                                </a>
                            @else
                                <p class="line-clamp-2 text-sm font-medium text-zinc-500 dark:text-zinc-400">
                                    {{ $item['title'] }}
                                </p>
                            @endif

                            <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $item['cover_label'] }}
                            </p>

                            <p class="mt-1 text-xs font-medium text-zinc-800 dark:text-zinc-200">
                                {{ $item['quantity'] }} × {{ number_format($item['unit_price'], 0, ',', '.') }} đ
                            </p>

                            @if (! $item['is_available'] && filled($item['issue_message']))
                                <p class="mt-1 text-xs font-medium text-amber-700 dark:text-amber-400">
                                    {{ $item['issue_message'] }}
                                </p>
                            @endif
                        </div>

                        <button
                            type="button"
                            wire:click="removeItem({{ $coverId }})"
                            wire:loading.attr="disabled"
                            wire:target="removeItem({{ $coverId }})"
                            aria-label="{{ __('Remove :title from cart', ['title' => $item['title']]) }}"
                            class="shrink-0 cursor-pointer rounded px-1.5 py-1 text-xs text-zinc-500 transition hover:bg-zinc-100 hover:text-red-600 disabled:opacity-50 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-red-400"
                        >
                            {{ __('Remove') }}
                        </button>
                    </li>
                @endforeach
            </ul>

            @if ($remainingCount > 0)
                <p class="border-t border-zinc-200 bg-zinc-50 px-4 py-2 text-center text-xs text-zinc-600 dark:border-zinc-800 dark:bg-zinc-800/60 dark:text-zinc-300">
                    {{ __('+:count more in your cart', ['count' => $remainingCount]) }}
                </p>
            @endif

            <div class="border-t border-zinc-200 bg-zinc-50 px-4 py-3 dark:border-zinc-800 dark:bg-zinc-900/80">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-zinc-600 dark:text-zinc-400">{{ __('Subtotal') }}</span>
                    <span class="font-semibold text-zinc-900 dark:text-zinc-100">
                        {{ number_format($cart['subtotal'], 0, ',', '.') }} đ
                    </span>
                </div>

                @if ($cart['has_issues'])
                    <p class="mt-1.5 text-xs text-amber-700 dark:text-amber-400">
                        {{ __('Some items need checking before checkout.') }}
                    </p>
                @endif

                <div class="mt-3 flex items-center gap-2">
                    <a
                        href="{{ route('cart.index') }}"
                        x-on:click="open = false"
                        class="flex-1 rounded-md border border-zinc-300 bg-white px-3 py-2 text-center text-xs font-medium text-zinc-800 hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:bg-zinc-700"
                    >
                        {{ __('View cart') }}
                    </a>

                    @if ($cart['can_checkout'] && $hasCheckoutRoute)
                        <a
                            href="{{ route('checkout.index') }}"
                            x-on:click="open = false"
                            class="flex-1 rounded-md bg-brand px-3 py-2 text-center text-xs font-medium text-on-brand hover:bg-brand-hover"
                        >
                            {{ __('Checkout') }}
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>