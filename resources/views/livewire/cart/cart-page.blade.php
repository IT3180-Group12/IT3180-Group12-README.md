@php
    $noticeClass = match ($noticeType) {
        'error' => 'border-danger/35 bg-brand-soft/60 text-danger',
        'warning' => 'border-warning/35 bg-surface text-warning',
        'success' => 'border-success/35 bg-surface text-success',
        default => 'border-line bg-surface text-ink-muted',
    };
@endphp

<div>
    <nav aria-label="{{ __('Breadcrumb') }}" class="mb-4 text-sm text-ink-muted">
        <a href="{{ route('home') }}" class="hover:text-ink hover:underline">{{ __('Home') }}</a>
        <span class="mx-1">/</span>
        <span class="text-ink">{{ __('Cart') }}</span>
    </nav>

    <div class="mb-6 flex flex-wrap items-baseline justify-between gap-2">
        <h1 class="text-2xl font-semibold text-ink">{{ __('Your cart') }}</h1>
        @if ($cart['items'] !== [])
            <p class="text-sm text-ink-muted">
                {{ trans_choice(':count book|:count books', $cart['total_quantity'], ['count' => $cart['total_quantity']]) }} ({{ trans_choice(':count item|:count items', $cart['item_count'], ['count' => $cart['item_count']]) }})
            </p>
        @endif
    </div>

    @if (filled($notice))
        <div
            role="{{ $noticeType === 'error' ? 'alert' : 'status' }}"
            class="mb-6 rounded-[0.625rem] border px-4 py-3 text-sm {{ $noticeClass }}"
        >
            {{ $notice }}
        </div>
    @endif

    @if ($cart['items'] !== [] && $cart['has_issues'])
        <div
            role="alert"
            class="mb-6 rounded-[0.625rem] border border-danger/35 bg-brand-soft/60 px-4 py-3 text-sm text-danger"
        >
            {{ __('Your cart contains items that are no longer available, out of stock, or exceed available stock. Please remove or adjust them before checkout.') }}
        </div>
    @endif

    @if ($cart['items'] === [])
        <div class="rounded-[0.625rem] border border-dashed border-line bg-surface/50 px-6 py-14 text-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto size-12 text-ink-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
            </svg>
            <h2 class="mt-4 text-lg font-medium text-ink">{{ __('Your cart is empty') }}</h2>
            <p class="mt-1 text-sm text-ink-muted">
                {{ __('Explore our available titles and pick your favorite books.') }}
            </p>
            <a
                href="{{ route('books.index') }}"
                class="mt-6 inline-flex items-center rounded-[0.625rem] bg-brand px-5 py-2.5 text-sm font-medium text-on-brand transition hover:bg-brand-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
            >
                {{ __('Continue shopping') }}
            </a>
        </div>
    @else
        <div class="grid gap-8 lg:grid-cols-[1fr_21.25rem]">
            <section aria-label="{{ __('Items in cart') }}">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <label class="inline-flex cursor-pointer items-center gap-2.5 text-sm font-medium text-ink">
                        <input
                            type="checkbox"
                            wire:click="toggleSelectAll"
                            @checked($allSelected)
                            x-effect="$el.indeterminate = @js($someSelected)"
                            aria-checked="{{ $allSelected ? 'true' : ($someSelected ? 'mixed' : 'false') }}"
                            class="size-4 cursor-pointer rounded border-line bg-paper accent-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                        >
                        <span>{{ __('Select all (:selected/:total)', ['selected' => $selectedCart['item_count'], 'total' => $cart['item_count']]) }}</span>
                    </label>

                    @if ($confirmingClear)
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="font-medium text-danger">{{ __('Confirm clearing your entire cart?') }}</span>
                            <button
                                type="button"
                                wire:click="clearCart"
                                wire:loading.attr="disabled"
                                wire:target="clearCart"
                                class="cursor-pointer rounded-md border border-danger/40 bg-brand-soft px-2.5 py-1 font-medium text-danger transition hover:bg-danger/15 disabled:opacity-50"
                            >
                                {{ __('Confirm') }}
                            </button>
                            <button
                                type="button"
                                wire:click="cancelClearCart"
                                class="cursor-pointer rounded-md border border-line bg-surface px-2.5 py-1 font-medium text-ink transition hover:bg-paper"
                            >
                                {{ __('Cancel') }}
                            </button>
                        </div>
                    @else
                        <button
                            type="button"
                            wire:click="askClearCart"
                            class="cursor-pointer text-xs font-medium text-ink-muted underline-offset-2 hover:text-danger hover:underline"
                        >
                            {{ __('Clear all') }}
                        </button>
                    @endif
                </div>

                <div class="space-y-4">
                    @foreach ($cart['items'] as $item)
                        @php
                            $coverId = $item['book_cover_id'];
                            $issueCode = $item['issue_code'];
                            $isHidden = $issueCode === \App\Services\CartService::ISSUE_BOOK_HIDDEN;
                            $isOutOfStock = $issueCode === \App\Services\CartService::ISSUE_OUT_OF_STOCK;
                            $isExceedsStock = $issueCode === \App\Services\CartService::ISSUE_EXCEEDS_STOCK;
                            $isUnavailableItem = $isHidden || $isOutOfStock;
                            $isSelected = in_array($coverId, $selectedCoverIds, true);
                            $rowTarget = "increment({$coverId}), decrement({$coverId}), updateItemQuantity({$coverId}), quantities.{$coverId}, removeItem({$coverId}), adjustToAvailableStock({$coverId}), toggleItemSelection({$coverId})";
                            $cardBorderClass = match ($issueCode) {
                                \App\Services\CartService::ISSUE_BOOK_HIDDEN, \App\Services\CartService::ISSUE_OUT_OF_STOCK => 'border-danger/40 bg-brand-soft/30',
                                \App\Services\CartService::ISSUE_EXCEEDS_STOCK => 'border-warning/40 bg-surface',
                                default => 'border-line bg-surface',
                            };
                        @endphp
                        <article
                            wire:key="cart-item-{{ $coverId }}"
                            wire:loading.class="opacity-60"
                            wire:target="{{ $rowTarget }}"
                            class="flex flex-col gap-4 rounded-[0.625rem] border p-4 transition-opacity sm:flex-row {{ $cardBorderClass }} {{ $isSelected ? '' : 'opacity-75' }}"
                        >
                            <div class="flex gap-3 sm:contents">
                                <div class="flex items-start pt-1 sm:items-center sm:pt-0">
                                    <input
                                        type="checkbox"
                                        wire:click="toggleItemSelection({{ $coverId }})"
                                        wire:loading.attr="disabled"
                                        wire:target="{{ $rowTarget }}, toggleSelectAll"
                                        @checked($isSelected)
                                        aria-label="{{ __('Select :title for checkout', ['title' => $item['title']]) }}"
                                        class="size-4 cursor-pointer rounded border-line bg-paper accent-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                                    >
                                </div>

                                <img
                                    src="{{ $item['cover_image'] }}"
                                    alt="{{ __('Book cover: :title', ['title' => $item['title']]) }}"
                                    class="h-24 w-18 shrink-0 rounded-md border border-line bg-paper object-cover sm:h-32 sm:w-24 {{ $isUnavailableItem ? 'opacity-60 grayscale' : '' }}"
                                >

                                <div class="min-w-0 flex-1 sm:hidden">
                                    @if (! $isHidden && filled($item['slug']))
                                        <a
                                            href="{{ route('books.show', $item['slug']) }}"
                                            class="line-clamp-2 text-base font-medium text-ink hover:underline"
                                        >
                                            {{ $item['title'] }}
                                        </a>
                                    @else
                                        <h2 class="line-clamp-2 text-base font-medium text-ink-muted">
                                            {{ $item['title'] }}
                                        </h2>
                                    @endif

                                    @if (filled($item['author']))
                                        <p class="mt-0.5 truncate text-sm text-ink-muted">
                                            {{ $item['author'] }}
                                        </p>
                                    @endif

                                    <p class="mt-1 text-sm font-semibold text-ink tabular-nums">
                                        {{ number_format($item['unit_price'], 0, ',', '.') }} đ
                                    </p>
                                </div>
                            </div>

                            <div class="flex min-w-0 flex-1 flex-col justify-between gap-3">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="min-w-0">
                                        <div class="hidden sm:block">
                                            @if (! $isHidden && filled($item['slug']))
                                                <a
                                                    href="{{ route('books.show', $item['slug']) }}"
                                                    class="line-clamp-2 text-base font-medium text-ink hover:underline"
                                                >
                                                    {{ $item['title'] }}
                                                </a>
                                            @else
                                                <h2 class="line-clamp-2 text-base font-medium text-ink-muted">
                                                    {{ $item['title'] }}
                                                </h2>
                                            @endif

                                            @if (filled($item['author']))
                                                <p class="mt-0.5 truncate text-sm text-ink-muted">
                                                    {{ $item['author'] }}
                                                </p>
                                            @endif
                                        </div>

                                        <div class="flex flex-wrap items-center gap-2 text-xs sm:mt-2">
                                            <span class="rounded border border-line bg-paper px-2 py-0.5 font-medium text-ink-muted">
                                                {{ $item['cover_label'] }}
                                            </span>

                                            @if ($item['is_available'])
                                                @if ($item['stock'] <= \App\Models\BookCover::LOW_STOCK_THRESHOLD)
                                                    <span class="font-medium text-warning">
                                                        {{ __('Only :count left', ['count' => $item['stock']]) }}
                                                    </span>
                                                @else
                                                    <span class="text-ink-muted">
                                                        {{ __(':count in stock', ['count' => $item['stock']]) }}
                                                    </span>
                                                @endif
                                            @endif
                                        </div>

                                        @if ($issueCode !== null && filled($item['issue_message']))
                                            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                                                <p class="font-medium {{ $isExceedsStock ? 'text-warning' : 'text-danger' }}">
                                                    {{ $item['issue_message'] }}
                                                </p>

                                                @if ($isExceedsStock && $item['stock'] > 0)
                                                    <button
                                                        type="button"
                                                        wire:click="adjustToAvailableStock({{ $coverId }})"
                                                        wire:loading.attr="disabled"
                                                        wire:target="{{ $rowTarget }}"
                                                        class="cursor-pointer rounded border border-warning/40 bg-paper px-2 py-0.5 font-medium text-warning transition hover:bg-surface disabled:opacity-50"
                                                    >
                                                        {{ __('Reduce to :count', ['count' => $item['stock']]) }}
                                                    </button>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    <div class="flex shrink-0 items-baseline justify-between gap-2 sm:block sm:text-right">
                                        <p class="hidden text-sm text-ink-muted tabular-nums sm:block">
                                            {{ __('Unit price: :price', ['price' => number_format($item['unit_price'], 0, ',', '.').' đ']) }}
                                        </p>
                                        <span class="text-xs text-ink-muted sm:hidden">{{ __('Total') }}</span>
                                        <p class="text-base font-semibold text-ink tabular-nums sm:mt-1">
                                            {{ number_format($item['line_total'], 0, ',', '.') }} đ
                                        </p>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-3">
                                    <div class="inline-flex items-center rounded-[0.625rem] border border-line bg-paper focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-navy">
                                        <button
                                            type="button"
                                            wire:click="decrement({{ $coverId }})"
                                            wire:loading.attr="disabled"
                                            wire:target="{{ $rowTarget }}"
                                            @disabled($isUnavailableItem || $item['quantity'] <= 1)
                                            aria-label="{{ __('Decrease quantity of :title', ['title' => $item['title']]) }}"
                                            class="cursor-pointer rounded-l-[0.625rem] px-3 py-1.5 text-sm font-medium text-ink transition hover:bg-surface disabled:cursor-not-allowed disabled:opacity-40"
                                        >
                                            −
                                        </button>
                                        <input
                                            type="number"
                                            min="1"
                                            max="{{ max(1, $item['stock']) }}"
                                            wire:model.live.debounce.350ms="quantities.{{ $coverId }}"
                                            wire:loading.attr="disabled"
                                            wire:target="{{ $rowTarget }}"
                                            @disabled($isUnavailableItem)
                                            aria-label="{{ __('Quantity of :title', ['title' => $item['title']]) }}"
                                            class="w-16 border-x border-line bg-transparent px-2 py-1.5 text-center text-sm tabular-nums text-ink focus:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                        <button
                                            type="button"
                                            wire:click="increment({{ $coverId }})"
                                            wire:loading.attr="disabled"
                                            wire:target="{{ $rowTarget }}"
                                            @disabled($isUnavailableItem || ! $item['can_increase'])
                                            aria-label="{{ __('Increase quantity of :title', ['title' => $item['title']]) }}"
                                            class="cursor-pointer rounded-r-[0.625rem] px-3 py-1.5 text-sm font-medium text-ink transition hover:bg-surface disabled:cursor-not-allowed disabled:opacity-40"
                                        >
                                            +
                                        </button>
                                    </div>

                                    <button
                                        type="button"
                                        wire:click="removeItem({{ $coverId }})"
                                        wire:loading.attr="disabled"
                                        wire:target="{{ $rowTarget }}"
                                        aria-label="{{ __('Remove :title from cart', ['title' => $item['title']]) }}"
                                        class="cursor-pointer rounded-md px-2.5 py-1.5 text-xs font-medium transition disabled:opacity-50
                                            {{ $isUnavailableItem
                                                ? 'border border-danger/40 bg-brand-soft text-danger hover:bg-danger/15'
                                                : 'text-ink-muted hover:bg-brand-soft/60 hover:text-danger' }}"
                                    >
                                        {{ $isUnavailableItem ? __('Remove from cart') : __('Remove') }}
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>

            @php
                $canProceedToCheckout = $selectedCart['items'] !== [] && $selectedCart['can_checkout'];
            @endphp

            <aside aria-label="{{ __('Order summary') }}" class="h-fit rounded-[0.625rem] border border-line bg-surface p-5 lg:sticky lg:top-6">
                <h2 class="text-lg font-semibold text-ink">{{ __('Order summary') }}</h2>

                <dl class="mt-4 space-y-2.5 border-b border-line pb-4 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-ink-muted">{{ __('Distinct items') }}</dt>
                        <dd class="font-medium text-ink">{{ trans_choice(':count title|:count titles', $selectedCart['item_count'], ['count' => $selectedCart['item_count']]) }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-ink-muted">{{ __('Total quantity') }}</dt>
                        <dd class="font-medium text-ink">{{ trans_choice(':count book|:count books', $selectedCart['total_quantity'], ['count' => $selectedCart['total_quantity']]) }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-ink-muted">{{ __('Subtotal') }}</dt>
                        <dd class="text-base font-semibold text-ink tabular-nums">
                            {{ number_format($selectedCart['subtotal'], 0, ',', '.') }} đ
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-2 text-xs text-ink-muted">
                        <dt>{{ __('Shipping fee') }}</dt>
                        <dd class="text-right tabular-nums">
                            @if ($selectedCart['item_count'] > 0)
                                {{ __(':fee (calculated at checkout)', ['fee' => number_format($shippingFee, 0, ',', '.').' đ']) }}
                            @else
                                0 đ
                            @endif
                        </dd>
                    </div>
                </dl>

                @if ($selectedCart['items'] === [])
                    <p class="mt-4 rounded-md border border-line bg-paper px-3 py-2 text-xs text-ink-muted">
                        {{ __('Select at least one book to proceed to checkout.') }}
                    </p>
                @elseif ($selectedCart['has_issues'])
                    <p class="mt-4 rounded-md border border-warning/35 bg-paper px-3 py-2 text-xs text-warning">
                        {{ __('Please resolve the flagged items before proceeding to checkout.') }}
                    </p>
                @endif

                <div class="mt-5 space-y-2.5">
                    <button
                        type="button"
                        wire:click="proceedToCheckout"
                        wire:loading.attr="disabled"
                        wire:target="proceedToCheckout"
                        @disabled(! $canProceedToCheckout)
                        class="w-full cursor-pointer rounded-[0.625rem] bg-brand px-4 py-2.5 text-center text-sm font-medium text-on-brand transition hover:bg-brand-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <span wire:loading.remove wire:target="proceedToCheckout">
                            {{ $selectedCart['item_count'] > 0 ? __('Proceed to checkout (:count)', ['count' => $selectedCart['item_count']]) : __('Proceed to checkout') }}
                        </span>
                        <span wire:loading wire:target="proceedToCheckout">{{ __('Checking cart...') }}</span>
                    </button>

                    @guest
                        @if ($canProceedToCheckout && Route::has('login'))
                            <p class="text-center text-xs text-ink-muted">
                                <a href="{{ route('login') }}" class="font-medium text-navy underline hover:no-underline">
                                    {{ __('Log in') }}
                                </a>
                                {{ __('to sync your cart with your account.') }}
                            </p>
                        @endif
                    @endguest

                    <a
                        href="{{ route('books.index') }}"
                        class="block w-full rounded-[0.625rem] border border-line bg-paper px-4 py-2.5 text-center text-sm font-medium text-ink transition hover:bg-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                    >
                        {{ __('Continue shopping') }}
                    </a>
                </div>
            </aside>
        </div>
    @endif
</div>
